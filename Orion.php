<?php

require_once __DIR__ . '/Personagem.php';

/**
 * Orion — O Virtuoso dos Ventos
 *
 * Identidade: Caçador de precisão com sistema de aljava (4 flechas).
 * A 4ª flecha de cada sequência sempre é um CRÍTICO (2x dano).
 * O Ato Final força a aljava para a última flecha e potencializa o crítico (3x).
 *
 * Flechas: recurso compartilhado entre o ataque básico e o Tiro Perfurante.
 * Recarregar e Passos Leves são as formas de repor a aljava.
 */
class Orion extends Personagem
{
    private const MAX_FLECHAS                 = 4;

    private const CUSTO_RECARREGAR            = 0;

    private const CUSTO_PASSOS_LEVES          = 20;
    private const BONUS_DEFESA_PASSOS         = 8;
    private const RECARGA_FLECHAS_PASSOS      = 2;

    private const CUSTO_TIRO_PERFURANTE       = 35;
    private const DANO_TIRO_PERFURANTE        = 28;
    private const PORCENTAGEM_DEFESA_IGNORADA = 40;

    private const CUSTO_ATO_FINAL             = 50;
    private const MULTIPLICADOR_CRITICO_NORMAL = 2; // 4ª flecha sem Ato Final: 2x
    private const MULTIPLICADOR_CRITICO_ATO    = 3; // 4ª flecha com Ato Final: 3x

    private int  $flechas      = self::MAX_FLECHAS;
    private bool $atoFinalAtivo = false;

    public function __construct(string $nome)
    {
        parent::__construct(
            nome:           $nome,
            tipo:           'O Virtuoso dos Ventos',
            vida:           95,
            ataque:         20,
            defesa:         10,
            energiaMaxima:  70,
            recargaEnergia: 14
        );
    }

    public function getHabilidades(): array
    {
        return [
            1 => 'Recarregar         (Custo: ' . self::CUSTO_RECARREGAR . ' energia) - Restaura as ' . self::MAX_FLECHAS . ' flechas da aljava',
            2 => 'Passos Leves       (Custo: ' . self::CUSTO_PASSOS_LEVES . ' energia) - +' . self::BONUS_DEFESA_PASSOS . ' de defesa por 1 turno e recarrega ' . self::RECARGA_FLECHAS_PASSOS . ' flechas',
            3 => 'Tiro Perfurante    (Custo: ' . self::CUSTO_TIRO_PERFURANTE . ' energia) - ' . self::DANO_TIRO_PERFURANTE . ' de dano ignorando ' . self::PORCENTAGEM_DEFESA_IGNORADA . '% da defesa. Consome 1 flecha',
            4 => '[SUPREMO] O Ato Final (Custo: ' . self::CUSTO_ATO_FINAL . ' energia) - Força a aljava para a última flecha com ' . self::MULTIPLICADOR_CRITICO_ATO . 'x de dano no próximo disparo. Age novamente.',
        ];
    }

    /**
     * Consome 1 flecha e retorna o multiplicador de dano.
     * A última flecha de cada sequência (quando flechas chega a 0) é crítica:
     *   - Sem Ato Final: 2x de dano.
     *   - Com Ato Final: 3x de dano (buff consumido imediatamente).
     */
    private function consumirFlecha(): int
    {
        $this->flechas--;
        if ($this->flechas > 0) return 1;

        // Última flecha — crítico
        $mult = $this->atoFinalAtivo ? self::MULTIPLICADOR_CRITICO_ATO : self::MULTIPLICADOR_CRITICO_NORMAL;
        $this->atoFinalAtivo = false;
        return $mult;
    }

    // Ataque básico — também consome 1 flecha.
    public function atacar(Personagem $alvo): string
    {
        if ($this->flechas <= 0) {
            throw new AcaoImpossivelException("A aljava está vazia! Use Recarregar (opção 3) antes de atirar.");
        }

        $mult = $this->consumirFlecha();

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou do ataque de {$this->nome}! (Flechas: {$this->flechas}/4)";
        }

        $dano = max(self::DANO_MINIMO, $this->ataque - $alvo->getDefesaEfetiva()) * $mult;
        $dano = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);

        $critico = $mult > 1 ? " CRITICO MAGNIFICO! ({$mult}x)" : "";
        return "🏹 {$this->nome} atacou {$alvo->getNome()} causando {$dano} de dano!{$critico} HP de {$alvo->getNome()}: {$alvo->getVida()} | Flechas: {$this->flechas}/" . self::MAX_FLECHAS . ".";
    }

    public function usarHabilidade(int $opcao, Personagem $alvo): string
    {
        return match ($opcao) {
            1 => $this->recarregar(),
            2 => $this->passosLeves(),
            3 => $this->tiroPerfurante($alvo),
            4 => $this->oAtoFinal(),
            default => throw new EntradaInvalidaException((string) $opcao, 'Escolha entre 1, 2, 3 ou 4.')
        };
    }

    private function recarregar(): string
    {
        $this->consumirEnergia(self::CUSTO_RECARREGAR, 'Recarregar');
        $this->flechas       = self::MAX_FLECHAS;
        $this->atoFinalAtivo = false; // perde o buff do Ato Final ao recarregar
        return "🔄 {$this->nome} recarregou a aljava. Flechas: {$this->flechas}/" . self::MAX_FLECHAS . ".";
    }

    private function passosLeves(): string
    {
        $this->consumirEnergia(self::CUSTO_PASSOS_LEVES, 'Passos Leves');
        $this->adicionarEfeito(new Efeito(Efeito::TIPO_DEFESA_BONUS, 1, self::BONUS_DEFESA_PASSOS));
        $this->flechas = min(self::MAX_FLECHAS, $this->flechas + self::RECARGA_FLECHAS_PASSOS);
        return "🍃 {$this->nome} moveu-se com leveza! +" . self::BONUS_DEFESA_PASSOS . " defesa por 1 turno e +" . self::RECARGA_FLECHAS_PASSOS . " flechas. Flechas: {$this->flechas}/" . self::MAX_FLECHAS . ".";
    }

    private function tiroPerfurante(Personagem $alvo): string
    {
        // Verificar flechas ANTES de consumir energia (evita gastar energia pra depois descobrir que a aljava está vazia)
        if ($this->flechas <= 0) {
            throw new AcaoImpossivelException("A aljava está vazia! Use Recarregar (opção 3) antes de atirar.");
        }
        $this->consumirEnergia(self::CUSTO_TIRO_PERFURANTE, 'Tiro Perfurante');

        $mult = $this->consumirFlecha();

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou do Tiro Perfurante! (Flechas: {$this->flechas}/4)";
        }

        $dano = max(self::DANO_MINIMO, self::DANO_TIRO_PERFURANTE - $alvo->getDefesaEfetivaComIgnorePercentual(self::PORCENTAGEM_DEFESA_IGNORADA)) * $mult;
        $dano = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);

        $critico = $mult > 1 ? " CRITICO MAGNIFICO! ({$mult}x)" : "";
        return "🏹 {$this->nome} usou Tiro Perfurante em {$alvo->getNome()} ignorando " . self::PORCENTAGEM_DEFESA_IGNORADA . "% da defesa, causando {$dano} de dano!{$critico} HP de {$alvo->getNome()}: {$alvo->getVida()} | Flechas: {$this->flechas}/" . self::MAX_FLECHAS . ".";
    }

    private function oAtoFinal(): string
    {
        $this->consumirEnergia(self::CUSTO_ATO_FINAL, 'O Ato Final');
        $this->flechas       = 1;
        $this->atoFinalAtivo = true;
        $this->concederTurnoExtra();
        return "🎭 {$this->nome} preparou O ATO FINAL! A aljava foi forçada para a última flecha — o próximo disparo causará dano " . self::MULTIPLICADOR_CRITICO_ATO . "x! {$this->nome} age novamente!";
    }

    // Sobrescreve para incluir o status da aljava no painel de combate.
    public function listarEfeitosAtivos(): string
    {
        $base  = parent::listarEfeitosAtivos();
        $aljava = "Aljava: {$this->flechas}/" . self::MAX_FLECHAS . ($this->atoFinalAtivo ? " [Ato Final!]" : "");
        return $base !== '' ? "{$aljava}, {$base}" : $aljava;
    }
}
