<?php

require_once __DIR__ . '/Personagem.php';

class Arthur extends Personagem
{
    private const CUSTO_GOLPE_ESCUDO         = 25;
    private const CUSTO_INVESTIDA_LANCA      = 30;
    private const CUSTO_JURAMENTO_CAVALEIRO  = 70;
    private const DANO_GOLPE_ESCUDO          = 19;
    private const DANO_INVESTIDA_LANCA       = 24;
    private const REDUCAO_DEFESA_ESCUDO      = 5;
    private const DURACAO_REDUCAO_ESCUDO     = 2; // dura 1 round completo (decrementa no turno do alvo)
    private const CURA_JURAMENTO             = 30;
    private const BONUS_DEFESA_JURAMENTO     = 12;
    private const DURACAO_JURAMENTO          = 2;

    // Passiva — Guardião
    private const MAX_ACUMULOS_RESILIENCIA   = 5;
    private const BONUS_DEFESA_POR_ACUMULO   = 1;

    public function __construct(string $nome)
    {
        parent::__construct(
            nome:           $nome,
            tipo:           'Cavaleiro da Lança',
            vida:           122,
            ataque:         15,
            defesa:         16,
            energiaMaxima:  70,
            recargaEnergia: 15
        );
    }

    public function getHabilidades(): array
    {
        return [
            1 => 'Golpe de Escudo         (Custo: ' . self::CUSTO_GOLPE_ESCUDO . ' energia) - Dano + reduz defesa do oponente por 1 round',
            2 => 'Investida de Lança      (Custo: ' . self::CUSTO_INVESTIDA_LANCA . ' energia) - Dano puro elevado',
            3 => '[SUPREMO] Juramento do Cavaleiro (Custo: ' . self::CUSTO_JURAMENTO_CAVALEIRO . ' energia) - Recupera HP e aumenta defesa por ' . self::DURACAO_JURAMENTO . ' turnos',
        ];
    }

    /**
     * Passiva: Guardião.
     * Sempre que Arthur recebe dano, acumula Resiliência (até o máximo),
     * aumentando permanentemente sua defesa base em +1 por acúmulo.
     */
    protected function aoReceberDano(int $dano): void
    {
        if ($dano <= 0) {
            return; // Dano zero (ex: ataque totalmente mitigado) não gera acúmulo.
        }
        if ($this->acumulosPassiva < self::MAX_ACUMULOS_RESILIENCIA) {
            $this->acumulosPassiva++;
            $this->aumentarDefesaBase(self::BONUS_DEFESA_POR_ACUMULO);
        }
    }

    /**
     * Sobrescreve o cálculo de defesa efetiva para evitar que o bônus do
     * Guardião (permanente, via acúmulos) e o bônus do Juramento do Cavaleiro
     * (temporário) se somem livremente. Em vez disso, apenas o maior dos dois
     * bônus de "defesa ativa" é aplicado, prevenindo um teto de defesa
     * matematicamente intransponível (ex: 23 do Guardião + 12 do Juramento = 35,
     * acima do ataque de qualquer personagem do elenco).
     */
    public function getDefesaEfetiva(): int
    {
        $defesaBaseSemGuardiao = $this->defesa - ($this->acumulosPassiva * self::BONUS_DEFESA_POR_ACUMULO);
        $bonusGuardiao         = $this->acumulosPassiva * self::BONUS_DEFESA_POR_ACUMULO;

        $bonusJuramento = 0;
        $defesaReduzida = 0;
        foreach ($this->efeitos as $efeito) {
            if ($efeito->getTipo() === Efeito::TIPO_DEFESA_BONUS && $efeito->estaAtivo()) {
                $bonusJuramento += $efeito->getValor();
            }
            if ($efeito->getTipo() === Efeito::TIPO_DEFESA_RED && $efeito->estaAtivo()) {
                $defesaReduzida += $efeito->getValor();
            }
        }

        // Usa apenas o MAIOR entre o bônus permanente do Guardião e o bônus
        // temporário do Juramento, em vez de somar os dois.
        $melhorBonusDefensivo = max($bonusGuardiao, $bonusJuramento);

        return max(0, $defesaBaseSemGuardiao + $melhorBonusDefensivo - $defesaReduzida);
    }

    public function usarHabilidade(int $opcao, Personagem $alvo): string
    {
        return match ($opcao) {
            1 => $this->golpeDeEscudo($alvo),
            2 => $this->investidaDeLanca($alvo),
            3 => $this->juramentoDoCavaleiro(),
            default => throw new EntradaInvalidaException((string) $opcao, 'Escolha entre 1, 2 ou 3.')
        };
    }

    private function golpeDeEscudo(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_GOLPE_ESCUDO, 'Golpe de Escudo');

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou do Golpe de Escudo!";
        }

        $defesaAlvo = $alvo->getDefesaEfetiva();
        $dano       = max(self::DANO_MINIMO, self::DANO_GOLPE_ESCUDO - $defesaAlvo);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);
        $alvo->adicionarEfeito(new Efeito(Efeito::TIPO_DEFESA_RED, self::DURACAO_REDUCAO_ESCUDO, self::REDUCAO_DEFESA_ESCUDO));

        return "🛡 {$this->nome} usou Golpe de Escudo em {$alvo->getNome()} causando {$dano} de dano e reduzindo " .
               self::REDUCAO_DEFESA_ESCUDO . " de defesa por 1 round! HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }

    private function investidaDeLanca(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_INVESTIDA_LANCA, 'Investida de Lança');

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou da Investida de Lança!";
        }

        $defesaAlvo = $alvo->getDefesaEfetiva();
        $dano       = max(self::DANO_MINIMO, self::DANO_INVESTIDA_LANCA - $defesaAlvo);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);

        return "⚔ {$this->nome} usou Investida de Lança em {$alvo->getNome()} causando {$dano} de dano! " .
               "HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }

    private function juramentoDoCavaleiro(): string
    {
        $this->consumirEnergia(self::CUSTO_JURAMENTO_CAVALEIRO, 'Juramento do Cavaleiro');
        $this->curar(self::CURA_JURAMENTO);
        $this->adicionarEfeito(new Efeito(Efeito::TIPO_DEFESA_BONUS, self::DURACAO_JURAMENTO, self::BONUS_DEFESA_JURAMENTO));

        return "🛡 {$this->nome} pronunciou o JURAMENTO DO CAVALEIRO! Recuperou " . self::CURA_JURAMENTO .
               " HP (HP atual: {$this->vidaAtual}) e ganhou +" . self::BONUS_DEFESA_JURAMENTO .
               " de defesa por " . self::DURACAO_JURAMENTO . " turnos!";
    }
}
