<?php

require_once __DIR__ . '/Personagem.php';

class Kael extends Personagem
{
    private const CUSTO_LAMINA_ENVENENADA  = 24;
    private const CUSTO_GOLPE_DUPLO        = 26;
    private const CUSTO_INSTINTO_SOMBRIO   = 45;
    private const DANO_LAMINA_ENVENENADA   = 29;
    private const DANO_GOLPE_DUPLO_UNICO   = 19;
    private const CARGAS_ESQUIVA           = 2;
    private const CHANCE_ESQUIVA           = 50;
    private const BONUS_DANO_INSTINTO      = 15;
    private const PORCENTAGEM_DEFESA_IGNORADA_GOLPE = 60;

    // Passiva — Mestre dos Venenos
    private const MAX_ACUMULOS_VENENO      = 5;
    private const DURACAO_VENENO           = 3;

    public function __construct(string $nome)
    {
        parent::__construct(
            nome:           $nome,
            tipo:           'Assassino das Sombras',
            vida:           100,
            ataque:         26,
            defesa:         7,
            energiaMaxima:  65,
            recargaEnergia: 15
        );
    }

    public function getHabilidades(): array
    {
        return [
            1 => 'Lâmina Envenenada (Custo: ' . self::CUSTO_LAMINA_ENVENENADA . ' energia) - ' . self::DANO_LAMINA_ENVENENADA . ' de dano + aplica 1 acúmulo de veneno (máx. ' . self::MAX_ACUMULOS_VENENO . ', 2 de dano/turno por acúmulo, até 10 de dano/turno no teto)',
            2 => 'Golpe Duplo        (Custo: ' . self::CUSTO_GOLPE_DUPLO . ' energia) - 2 ataques ignorando ' . self::PORCENTAGEM_DEFESA_IGNORADA_GOLPE . '% da defesa, +1 dano por acúmulo de veneno no alvo',
            3 => '[SUPREMO] Instinto Sombrio  (Custo: ' . self::CUSTO_INSTINTO_SOMBRIO . ' energia) - ganha ' . self::CARGAS_ESQUIVA . ' cargas de esquiva (' . self::CHANCE_ESQUIVA . '% de chance cada, sem expirar) + próximo ataque com +' . self::BONUS_DANO_INSTINTO . ' de dano. Joga novamente.',
        ];
    }

    public function usarHabilidade(int $opcao, Personagem $alvo): string
    {
        return match ($opcao) {
            1 => $this->laminaEnvenenada($alvo),
            2 => $this->golpeDuplo($alvo),
            3 => $this->instintoSombrio(),
            default => throw new EntradaInvalidaException((string) $opcao, 'Escolha entre 1, 2 ou 3.')
        };
    }

    private function laminaEnvenenada(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_LAMINA_ENVENENADA, 'Lâmina Envenenada');

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou da Lâmina Envenenada!";
        }

        $defesaAlvo = $alvo->getDefesaEfetiva();
        $dano       = max(self::DANO_MINIMO, self::DANO_LAMINA_ENVENENADA - $defesaAlvo);
        $dano       = $this->consumirBonusDanoProximo($dano);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);
        $alvo->aplicarVeneno(self::MAX_ACUMULOS_VENENO, self::DURACAO_VENENO);

        $acumulos = $alvo->getAcumulosVeneno();

        return "🗡 {$this->nome} usou Lâmina Envenenada em {$alvo->getNome()} causando {$dano} de dano! " .
               "Veneno agora em {$acumulos} acúmulo(s). HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }

    private function golpeDuplo(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_GOLPE_DUPLO, 'Golpe Duplo');

        // O bônus por acúmulo é calculado uma vez, no início da habilidade,
        // já que os acúmulos de veneno do alvo não mudam durante este ataque.
        $bonusPorAcumulo = $alvo->getAcumulosVeneno();

        $danoTotal = 0;
        $detalhes  = [];

        for ($i = 1; $i <= 2; $i++) {
            if ($alvo->tentarEsquivarCarga(50)) {
                $detalhes[] = "Golpe {$i}: esquivou!";
                continue;
            }
            $defesaAlvo = $alvo->getDefesaEfetivaComIgnorePercentual(self::PORCENTAGEM_DEFESA_IGNORADA_GOLPE);
            $dano       = max(self::DANO_MINIMO, self::DANO_GOLPE_DUPLO_UNICO - $defesaAlvo) + $bonusPorAcumulo;
            $dano       = ($i === 1) ? $this->consumirBonusDanoProximo($dano) : $dano;
            $dano       = $alvo->aplicarAmplificacaoDano($dano);
            $alvo->receberDano($dano);
            $danoTotal += $dano;
            $detalhes[] = "Golpe {$i}: {$dano} dano";
        }

        $sufixoBonus = $bonusPorAcumulo > 0 ? " (+{$bonusPorAcumulo} por acúmulo de veneno em cada golpe)" : '';

        return "🗡 {$this->nome} usou Golpe Duplo! " . implode(' | ', $detalhes) . $sufixoBonus .
               " | Total: {$danoTotal} dano. HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }

    private function instintoSombrio(): string
    {
        $this->consumirEnergia(self::CUSTO_INSTINTO_SOMBRIO, 'Instinto Sombrio');
        // O efeito de esquiva agora funciona por cargas: "duracao" é irrelevante
        // aqui (usamos 1 só para satisfazer estaAtivo() internamente), o que
        // importa é o "valor", que representa o número de cargas disponíveis.
        $this->adicionarEfeito(new Efeito(Efeito::TIPO_ESQUIVA, 1, self::CARGAS_ESQUIVA));
        $this->adicionarEfeito(new Efeito(Efeito::TIPO_BONUS_DANO_PROXIMO, 1, self::BONUS_DANO_INSTINTO));
        $this->concederTurnoExtra();

        return "🌑 {$this->nome} ativou o INSTINTO SOMBRIO! Ganhou " . self::CARGAS_ESQUIVA .
               " cargas de esquiva (" . self::CHANCE_ESQUIVA . "% de chance cada, sem expirar) " .
               "e o próximo ataque causará +" . self::BONUS_DANO_INSTINTO . " de dano! {$this->nome} age novamente!";
    }
}
