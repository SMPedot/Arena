<?php

require_once __DIR__ . '/Combatente.php';
require_once __DIR__ . '/Efeito.php';
require_once __DIR__ . '/Excecao.php';

abstract class Personagem implements Combatente
{
    public const DANO_MINIMO             = 0;
    public const BONUS_DEFESA_BASE       = 10;
    public const DANO_POR_ACUMULO_VENENO = 2;

    protected string $nome;
    protected string $tipo;
    protected int    $vidaMaxima;
    protected int    $vidaAtual;
    protected int    $ataque;
    protected int    $defesa;
    protected int    $energiaMaxima;
    protected int    $energiaAtual;
    protected int    $recargaEnergia;

    /** @var Efeito[] */
    protected array $efeitos = [];

    /**
     * Efeitos que ESTE personagem aplicou EM OUTROS (ex: redução de defesa que
     * Merlin colocou no Arthur). Guardados aqui para que o decremento de duração
     * ocorra no turno do APLICADOR, não no turno de quem recebeu — garantindo
     * que o buff/debuff sobreviva até o próximo golpe de quem o aplicou.
     * @var Efeito[]
     */
    protected array $efeitosAplicadosEmOutros = [];

    protected bool $defendendo       = false;
    protected bool $concedeTurnoExtra = false;

    // Contador genérico compartilhado pelas passivas (Condutor Arcano/Merlin,
    // Guardião/Arthur, Instinto Sanguinário/Lilith, acúmulos de veneno/Kael).
    protected int $acumulosPassiva = 0;

    public function __construct(
        string $nome,
        string $tipo,
        int    $vida,
        int    $ataque,
        int    $defesa,
        int    $energiaMaxima,
        int    $recargaEnergia
    ) {
        $this->nome           = $nome;
        $this->tipo           = $tipo;
        $this->vidaMaxima     = $vida;
        $this->vidaAtual      = $vida;
        $this->ataque         = $ataque;
        $this->defesa         = $defesa;
        $this->energiaMaxima  = $energiaMaxima;
        $this->energiaAtual   = $energiaMaxima;
        $this->recargaEnergia = $recargaEnergia;
    }

    // ── Getters ──────────────────────────────────────────────────────────────

    public function getNome(): string       { return $this->nome; }
    public function getTipo(): string       { return $this->tipo; }
    public function getVida(): int          { return $this->vidaAtual; }
    public function getVidaMaxima(): int    { return $this->vidaMaxima; }
    public function getAtaque(): int        { return $this->ataque; }
    public function getDefesa(): int        { return $this->defesa; }
    public function getEnergia(): int       { return $this->energiaAtual; }
    public function getEnergiaMaxima(): int { return $this->energiaMaxima; }
    public function estaVivo(): bool        { return $this->vidaAtual > 0; }
    public function getAcumulosPassiva(): int { return $this->acumulosPassiva; }

    protected function aumentarDefesaBase(int $qtd): void { $this->defesa += $qtd; }
    protected function aumentarAtaqueBase(int $qtd): void { $this->ataque += $qtd; }

    // ── Estado de turno ───────────────────────────────────────────────────────

    public function estaInativo(): bool
    {
        foreach ($this->efeitos as $e) {
            if ($e->getTipo() === Efeito::TIPO_INATIVO && $e->estaAtivo()) return true;
        }
        return false;
    }

    // Cargas de esquiva (Kael): não expiram por turno, só são consumidas ao esquivar.
    public function temCargaEsquiva(): bool
    {
        foreach ($this->efeitos as $e) {
            if ($e->getTipo() === Efeito::TIPO_ESQUIVA && $e->getValor() > 0) return true;
        }
        return false;
    }

    /**
     * Tenta esquivar de um ataque. Se houver carga disponível, rola a chance;
     * sucesso: consome 1 carga e retorna true. Falha: carga preservada.
     */
    public function tentarEsquivarCarga(int $chance): bool
    {
        foreach ($this->efeitos as $efeito) {
            if ($efeito->getTipo() !== Efeito::TIPO_ESQUIVA || $efeito->getValor() <= 0) continue;

            if (rand(1, 100) <= $chance) {
                $efeito->consumirCarga();
                if ($efeito->getValor() <= 0) {
                    $this->efeitos = array_values(array_filter($this->efeitos, fn($e) => $e !== $efeito));
                }
                return true;
            }
            return false; // teve carga mas rolagem falhou — carga intacta
        }
        return false;
    }

    // ── Ações base ────────────────────────────────────────────────────────────

    public function atacar(Personagem $alvo): string
    {
        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou do ataque de {$this->nome}!";
        }
        $dano = max(self::DANO_MINIMO, $this->ataque - $alvo->getDefesaEfetiva());
        $dano = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);
        return "{$this->nome} atacou {$alvo->getNome()} causando {$dano} de dano! {$alvo->getNome()} agora tem {$alvo->getVida()} HP.";
    }

    public function defender(): string
    {
        $this->defendendo = true;
        $this->adicionarEfeito(new Efeito(Efeito::TIPO_DEFESA_BONUS, 1, self::BONUS_DEFESA_BASE));
        return "{$this->nome} assumiu postura defensiva! (Defesa +" . self::BONUS_DEFESA_BASE . " até o próximo turno)";
    }

    abstract public function usarHabilidade(int $opcao, Personagem $alvo): string;
    abstract public function getHabilidades(): array;

    // ── Mecânicas de vida e energia ───────────────────────────────────────────

    public function receberDano(int $dano): void
    {
        $this->vidaAtual = max(0, $this->vidaAtual - $dano);
        $this->aoReceberDano($dano);
    }

    // Hook para passivas reativas (Arthur: Guardião; Lilith: Sangue Demoníaco).
    protected function aoReceberDano(int $dano): void {}

    public function curar(int $qtd): void
    {
        $this->vidaAtual = min($this->vidaMaxima, $this->vidaAtual + $qtd);
    }

    public function consumirEnergia(int $qtd, string $habilidade): void
    {
        if ($this->energiaAtual < $qtd) {
            throw new EnergiaInsuficienteException($habilidade, $qtd, $this->energiaAtual);
        }
        $this->energiaAtual -= $qtd;
    }

    public function regenerarEnergia(): void
    {
        $this->energiaAtual = min($this->energiaMaxima, $this->energiaAtual + $this->recargaEnergia);
    }

    protected function concederTurnoExtra(): void { $this->concedeTurnoExtra = true; }

    public function consumirTurnoExtra(): bool
    {
        if (!$this->concedeTurnoExtra) return false;
        $this->concedeTurnoExtra = false;
        return true;
    }

    // ── Sistema de efeitos ────────────────────────────────────────────────────

    public function adicionarEfeito(Efeito $efeito): void
    {
        $this->efeitos[] = $efeito;
    }

    /**
     * Aplica um efeito em outro personagem e, se marcado para decair no turno
     * do aplicador, mantém referência local para controlar o decremento.
     */
    public function aplicarEfeitoEm(Personagem $alvo, Efeito $efeito): void
    {
        $alvo->adicionarEfeito($efeito);
        if ($efeito->decaiNoTurnoDoAplicador()) {
            $this->efeitosAplicadosEmOutros[] = $efeito;
        }
    }

    private function processarEfeitosAplicadosEmOutros(): void
    {
        foreach ($this->efeitosAplicadosEmOutros as $e) {
            if ($e->estaAtivo()) $e->decrementarDuracao();
        }
        $this->efeitosAplicadosEmOutros = array_values(
            array_filter($this->efeitosAplicadosEmOutros, fn($e) => $e->estaAtivo())
        );
    }

    // ── Cálculo de dano e defesa ──────────────────────────────────────────────

    public function getDefesaEfetiva(): int
    {
        $total = $this->defesa;
        foreach ($this->efeitos as $e) {
            if (!$e->estaAtivo()) continue;
            if ($e->getTipo() === Efeito::TIPO_DEFESA_BONUS) $total += $e->getValor();
            if ($e->getTipo() === Efeito::TIPO_DEFESA_RED)   $total = max(0, $total - $e->getValor());
        }
        return $total;
    }

    public function getDefesaEfetivaComIgnorePercentual(int $pct): int
    {
        return (int) round($this->getDefesaEfetiva() * (1 - $pct / 100));
    }

    public function aplicarAmplificacaoDano(int $dano): int
    {
        foreach ($this->efeitos as $e) {
            if ($e->getTipo() === Efeito::TIPO_DANO_AMP && $e->estaAtivo()) {
                $dano += $e->getValor();
            }
        }
        return $dano;
    }

    /**
     * Processa os efeitos no início do turno do personagem.
     * Regras de decremento por tipo:
     *  - VENENO: causa dano; decrementa normalmente.
     *  - ESQUIVA / FRENESI: funcionam por cargas, não por tempo — nunca decrementados aqui.
     *  - INATIVO: decrementado só em consumirInatividade(), quando o turno é de fato perdido.
     *  - decaiNoTurnoDoAplicador: já decrementado em processarEfeitosAplicadosEmOutros().
     *  - Todos os outros: decrementam normalmente.
     */
    public function processarEfeitos(): array
    {
        $msgs = [];
        $this->processarEfeitosAplicadosEmOutros();

        $semDecremento = [Efeito::TIPO_ESQUIVA, Efeito::TIPO_FRENESI, Efeito::TIPO_INATIVO];

        foreach ($this->efeitos as $efeito) {
            if (!$efeito->estaAtivo()) continue;

            if ($efeito->getTipo() === Efeito::TIPO_VENENO) {
                $acumulos = $efeito->getValor();
                $dano     = $acumulos * self::DANO_POR_ACUMULO_VENENO;
                $this->receberDano($dano);
                $msgs[] = "☠ {$this->nome} sofreu {$dano} de dano por veneno ({$acumulos} acúmulo(s) x " . self::DANO_POR_ACUMULO_VENENO . ")! HP: {$this->vidaAtual}";
            }

            if (in_array($efeito->getTipo(), $semDecremento) || $efeito->decaiNoTurnoDoAplicador()) {
                continue;
            }

            $efeito->decrementarDuracao();
        }

        // Preserva Inativo mesmo que momentaneamente "expirado" — removido só por consumirInatividade()
        $this->efeitos = array_values(array_filter(
            $this->efeitos,
            fn($e) => $e->estaAtivo() || $e->getTipo() === Efeito::TIPO_INATIVO
        ));
        $this->defendendo = false;
        return $msgs;
    }

    // Decrementa exatamente 1 turno de inatividade — chamado pelo loop principal
    // somente quando o turno foi efetivamente perdido, garantindo N perdas para N de duração.
    public function consumirInatividade(): void
    {
        foreach ($this->efeitos as $e) {
            if ($e->getTipo() === Efeito::TIPO_INATIVO && $e->estaAtivo()) {
                $e->decrementarDuracao();
            }
        }
        $this->efeitos = array_values(array_filter($this->efeitos, fn($e) => $e->estaAtivo()));
    }

    // ── Mecânicas específicas (veneno, frenesi, bônus de dano) ───────────────

    public function getAcumulosVeneno(): int
    {
        foreach ($this->efeitos as $e) {
            if ($e->getTipo() === Efeito::TIPO_VENENO && $e->estaAtivo()) return $e->getValor();
        }
        return 0;
    }

    // Aplica ou reaplica veneno: incrementa acúmulos até o máximo e renova a duração.
    public function aplicarVeneno(int $maxAcumulos, int $duracao): void
    {
        foreach ($this->efeitos as $efeito) {
            if ($efeito->getTipo() === Efeito::TIPO_VENENO && $efeito->estaAtivo()) {
                $novo = min($maxAcumulos, $efeito->getValor() + 1);
                $this->efeitos = array_values(array_filter($this->efeitos, fn($e) => $e !== $efeito));
                $this->efeitos[] = new Efeito(Efeito::TIPO_VENENO, $duracao, $novo);
                return;
            }
        }
        $this->efeitos[] = new Efeito(Efeito::TIPO_VENENO, $duracao, 1);
    }

    public function getCargasDeEfeito(string $tipo): int
    {
        foreach ($this->efeitos as $e) {
            if ($e->getTipo() === $tipo && $e->getValor() > 0) return $e->getValor();
        }
        return 0;
    }

    // Concede (ou empilha) cargas de um efeito por consumo (igual ao padrão de esquiva).
    public function empilharCargas(string $tipo, int $novas, int $max): void
    {
        foreach ($this->efeitos as $efeito) {
            if ($efeito->getTipo() === $tipo && $efeito->getValor() > 0) {
                $novo = min($max, $efeito->getValor() + $novas);
                $this->efeitos = array_values(array_filter($this->efeitos, fn($e) => $e !== $efeito));
                $this->efeitos[] = new Efeito($tipo, 1, $novo);
                return;
            }
        }
        $this->efeitos[] = new Efeito($tipo, 1, min($max, $novas));
    }

    // Frenesi (Lilith): cura % do dano causado e consome 1 carga.
    public function aplicarFrenesiSeAtivo(int $dano, int $pctCura): void
    {
        foreach ($this->efeitos as $efeito) {
            if ($efeito->getTipo() === Efeito::TIPO_FRENESI && $efeito->getValor() > 0) {
                $this->curar((int) round($dano * $pctCura / 100));
                $efeito->consumirCarga();
                if ($efeito->getValor() <= 0) {
                    $this->efeitos = array_values(array_filter($this->efeitos, fn($e) => $e !== $efeito));
                }
                return;
            }
        }
    }

    // Bônus de dano único para o próximo golpe (Condutor Arcano/Merlin, Instinto Sombrio/Kael).
    public function consumirBonusDanoProximo(int $dano): int
    {
        foreach ($this->efeitos as $efeito) {
            if ($efeito->getTipo() === Efeito::TIPO_BONUS_DANO_PROXIMO && $efeito->estaAtivo()) {
                $dano += $efeito->getValor();
                $this->efeitos = array_values(array_filter($this->efeitos, fn($e) => $e !== $efeito));
                break;
            }
        }
        return $dano;
    }

    // ── Interface visual ──────────────────────────────────────────────────────

    public function listarEfeitosAtivos(): string
    {
        $ativos = array_filter($this->efeitos, fn($e) => $e->estaAtivo());
        if (empty($ativos)) return '';

        $nomes = [
            Efeito::TIPO_VENENO            => 'Veneno',
            Efeito::TIPO_ESQUIVA           => 'Esquiva',
            Efeito::TIPO_DEFESA_BONUS      => 'Defesa+',
            Efeito::TIPO_INATIVO           => 'Inativo',
            Efeito::TIPO_DANO_AMP          => 'DanoAmp',
            Efeito::TIPO_DEFESA_RED        => 'Defesa-',
            Efeito::TIPO_FRENESI           => 'Frenesi',
            Efeito::TIPO_BONUS_DANO_PROXIMO => 'BonusDano',
        ];

        $partes = [];
        foreach ($ativos as $e) {
            $nome    = $nomes[$e->getTipo()] ?? $e->getTipo();
            $partes[] = $e->getValor() > 0 ? "{$nome}({$e->getValor()})" : $nome;
        }
        return implode(', ', $partes);
    }

    public function barraVida(): string
    {
        $cheio = (int) round(($this->vidaAtual / $this->vidaMaxima) * 20);
        return '[' . str_repeat('#', $cheio) . str_repeat('-', 20 - $cheio) . ']';
    }

    public function barraEnergia(): string
    {
        $cheio = (int) round(($this->energiaAtual / $this->energiaMaxima) * 10);
        return '[' . str_repeat('*', $cheio) . str_repeat('.', 10 - $cheio) . ']';
    }
}
