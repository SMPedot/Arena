<?php

class Efeito
{
    public const TIPO_VENENO       = 'veneno';
    public const TIPO_ESQUIVA      = 'esquiva';
    public const TIPO_DEFESA_BONUS = 'defesa_bonus';
    public const TIPO_INATIVO      = 'inativo';
    public const TIPO_DANO_AMP     = 'dano_amplificado';
    public const TIPO_DEFESA_RED   = 'defesa_reduzida';
    public const TIPO_FRENESI      = 'frenesi';            // cura % do dano causado
    public const TIPO_BONUS_DANO_PROXIMO = 'bonus_dano_proximo'; // bônus único, consumido no próximo golpe

    private string $tipo;
    private int    $duracaoRestante;
    private int    $valor;

    /**
     * Quando true, este efeito só perde duração quando o personagem que o
     * APLICOU processa seus próprios efeitos (início do turno do aplicador),
     * em vez de quando o personagem que o RECEBEU processa os dele.
     *
     * Isso garante que debuffs como "reduz defesa por 1 turno" sobrevivam
     * até o próximo ataque de quem os aplicou, em vez de expirarem
     * silenciosamente no turno do alvo (que ocorre primeiro).
     */
    private bool $decaiNoTurnoDoAplicador;

    public function __construct(
        string $tipo,
        int    $duracao,
        int    $valor = 0,
        bool   $decaiNoTurnoDoAplicador = false
    ) {
        $this->tipo                    = $tipo;
        $this->duracaoRestante         = $duracao;
        $this->valor                   = $valor;
        $this->decaiNoTurnoDoAplicador = $decaiNoTurnoDoAplicador;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function getValor(): int
    {
        return $this->valor;
    }

    public function getDuracaoRestante(): int
    {
        return $this->duracaoRestante;
    }

    public function decaiNoTurnoDoAplicador(): bool
    {
        return $this->decaiNoTurnoDoAplicador;
    }

    public function decrementarDuracao(): void
    {
        $this->duracaoRestante--;
    }

    /**
     * Consome 1 carga do valor do efeito (usado por sistemas de cargas,
     * como esquiva acumulável, em vez de duração baseada em turnos).
     */
    public function consumirCarga(): void
    {
        $this->valor = max(0, $this->valor - 1);
    }

    public function estaAtivo(): bool
    {
        return $this->duracaoRestante > 0;
    }
}
