<?php

require_once __DIR__ . '/Personagem.php';

class Lilith extends Personagem
{
    private const CUSTO_SEDE_DE_SANGUE   = 28;
    private const CUSTO_LAMINA_SOMBRIA   = 25;
    private const CUSTO_PACTO_DEMONICO   = 50;
    private const DANO_LAMINA_SOMBRIA    = 36;

    // Sede de Sangue — Frenesi (cargas de cura por ataque, igual à esquiva do Kael)
    private const PORCENTAGEM_FRENESI      = 50; // % do dano causado, curado por carga consumida
    private const CARGAS_FRENESI_POR_USO   = 3;  // cargas concedidas a cada uso (empilha se já houver)
    private const MAX_CARGAS_FRENESI       = 5;  // teto de cargas acumuláveis

    // Sede de Sangue — Instinto Sanguinário (chance de crítico, acumula por uso, permanente na luta)
    private const MAX_ACUMULOS_CRITICO_SANGUINARIO   = 4;
    private const BONUS_CHANCE_CRITICO_POR_ACUMULO   = 6;   // % de chance crítica por acúmulo (máx 24%)
    private const MULTIPLICADOR_DANO_CRITICO         = 150; // % do dano normal (1.5x) em caso de crítico

    // Pacto Demoníaco
    private const PORCENTAGEM_SACRIFICIO     = 50; // % da vida atual sacrificada
    private const MULTIPLICADOR_DANO_PACTO   = 95; // % da vida sacrificada que se torna dano
    private const PORCENTAGEM_DEFESA_IGNORADA = 35;

    // Passiva — Sangue Demoníaco
    private const LIMITE_VIDA_PASSIVA   = 50; // % da vida máxima
    private const BONUS_ATAQUE_PASSIVA  = 4;
    private bool $passivaSangueAtivada = false;

    public function __construct(string $nome)
    {
        parent::__construct(
            nome:           $nome,
            tipo:           'Demônia Sanguinária',
            vida:           95,
            ataque:         23,
            defesa:         9,
            energiaMaxima:  70,
            recargaEnergia: 18
        );
    }

    public function getHabilidades(): array
    {
        return [
            1 => 'Sede de Sangue  (Custo: ' . self::CUSTO_SEDE_DE_SANGUE . ' energia) - Ganha ' . self::CARGAS_FRENESI_POR_USO .
                 ' carga(s) de Frenesi (cura ' . self::PORCENTAGEM_FRENESI . '% do dano por ataque, até ' . self::MAX_CARGAS_FRENESI .
                 ' cargas) e +' . self::BONUS_CHANCE_CRITICO_POR_ACUMULO . '% de chance crítica permanente (máx. ' .
                 (self::MAX_ACUMULOS_CRITICO_SANGUINARIO * self::BONUS_CHANCE_CRITICO_POR_ACUMULO) . '%). Joga novamente.',
            2 => 'Lâmina Sombria  (Custo: ' . self::CUSTO_LAMINA_SOMBRIA . ' energia) - Dano puro elevado',
            3 => '[SUPREMO] Pacto Demoníaco (Custo: ' . self::CUSTO_PACTO_DEMONICO . ' energia) - Sacrifica ' . self::PORCENTAGEM_SACRIFICIO . '% da vida atual para causar dano massivo, ignorando ' . self::PORCENTAGEM_DEFESA_IGNORADA . '% da defesa do alvo',
        ];
    }

    /**
     * Passiva: Sangue Demoníaco.
     * Ao cair abaixo de 50% da vida máxima por qualquer motivo (dano recebido
     * ou sacrifício do próprio Pacto), Lilith ganha +4 de ataque permanente,
     * uma única vez por batalha.
     */
    private function verificarSangueDemoniaco(): void
    {
        if ($this->passivaSangueAtivada) {
            return;
        }
        $limiteVida = $this->vidaMaxima * self::LIMITE_VIDA_PASSIVA / 100;
        if ($this->vidaAtual < $limiteVida) {
            $this->passivaSangueAtivada = true;
            $this->aumentarAtaqueBase(self::BONUS_ATAQUE_PASSIVA);
        }
    }

    protected function aoReceberDano(int $dano): void
    {
        $this->verificarSangueDemoniaco();
    }

    /**
     * Instinto Sanguinário: rola a chance crítica acumulada (via $acumulosPassiva,
     * reaproveitado do mesmo campo genérico usado por outras passivas do elenco)
     * e, em caso de sucesso, multiplica o dano por MULTIPLICADOR_DANO_CRITICO.
     * Retorna [dano_final, foi_critico].
     */
    private function rolarCritico(int $dano): array
    {
        $chance = $this->acumulosPassiva * self::BONUS_CHANCE_CRITICO_POR_ACUMULO;
        if ($chance > 0 && rand(1, 100) <= $chance) {
            return [(int) round($dano * self::MULTIPLICADOR_DANO_CRITICO / 100), true];
        }
        return [$dano, false];
    }

    // Sobrescreve o ataque básico para aplicar vampirismo passivo, Frenesi e Crítico
    public function atacar(Personagem $alvo): string
    {
        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou do ataque de {$this->nome}!";
        }

        $defesaAlvo = $alvo->getDefesaEfetiva();
        $dano       = max(self::DANO_MINIMO, $this->ataque - $defesaAlvo);
        [$dano, $critico] = $this->rolarCritico($dano);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);

        $this->aplicarFrenesiSeAtivo($dano, self::PORCENTAGEM_FRENESI);

        $sufixoCritico = $critico ? ' 💥 CRÍTICO!' : '';

        return "😈 {$this->nome} atacou {$alvo->getNome()} causando {$dano} de dano!{$sufixoCritico} " .
               "HP de {$alvo->getNome()}: {$alvo->getVida()} | HP de {$this->nome}: {$this->vidaAtual}.";
    }

    public function usarHabilidade(int $opcao, Personagem $alvo): string
    {
        return match ($opcao) {
            1 => $this->sedeDeSangue($alvo),
            2 => $this->laminaSombria($alvo),
            3 => $this->pactoDemonico($alvo),
            default => throw new EntradaInvalidaException((string) $opcao, 'Escolha entre 1, 2 ou 3.')
        };
    }

    private function sedeDeSangue(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_SEDE_DE_SANGUE, 'Sede de Sangue');

        // Frenesi agora empilha cargas (consumidas 1 por ataque, com cura),
        // em vez de durar um número fixo de turnos — igual à esquiva do Kael.
        $this->empilharCargas(Efeito::TIPO_FRENESI, self::CARGAS_FRENESI_POR_USO, self::MAX_CARGAS_FRENESI);

        // Instinto Sanguinário: cada uso de Sede de Sangue soma 1 acúmulo
        // permanente de chance crítica (não decai, não é consumido — só é
        // resetado se a luta acabar). Substitui o antigo debuff de defesa
        // no alvo: agora a habilidade é pura autobuff, sem afetar o oponente.
        if ($this->acumulosPassiva < self::MAX_ACUMULOS_CRITICO_SANGUINARIO) {
            $this->acumulosPassiva++;
        }

        $this->concederTurnoExtra();

        $cargasAtuais = $this->getCargasDeEfeito(Efeito::TIPO_FRENESI);
        $chanceAtual  = $this->acumulosPassiva * self::BONUS_CHANCE_CRITICO_POR_ACUMULO;

        return "🩸 {$this->nome} revelou sua natureza demoníaca! Frenesi agora com {$cargasAtuais} carga(s) " .
               "(cura " . self::PORCENTAGEM_FRENESI . "% do dano por ataque) e chance crítica em {$chanceAtual}% " .
               "({$this->acumulosPassiva}/" . self::MAX_ACUMULOS_CRITICO_SANGUINARIO . " acúmulos)! {$this->nome} age novamente!";
    }

    private function laminaSombria(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_LAMINA_SOMBRIA, 'Lâmina Sombria');

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou da Lâmina Sombria!";
        }

        $defesaAlvo = $alvo->getDefesaEfetiva();
        $dano       = max(self::DANO_MINIMO, self::DANO_LAMINA_SOMBRIA - $defesaAlvo);
        [$dano, $critico] = $this->rolarCritico($dano);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);

        $this->aplicarFrenesiSeAtivo($dano, self::PORCENTAGEM_FRENESI);

        $sufixoCritico = $critico ? ' 💥 CRÍTICO!' : '';

        return "⚫ {$this->nome} usou Lâmina Sombria em {$alvo->getNome()} causando {$dano} de dano!{$sufixoCritico} " .
               "HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }

    private function pactoDemonico(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_PACTO_DEMONICO, 'Pacto Demoníaco');

        // Sacrifica 50% da vida ATUAL (não da máxima), nunca derrubando abaixo de 1
        $sacrificio = (int) floor($this->vidaAtual * self::PORCENTAGEM_SACRIFICIO / 100);
        $sacrificio = min($sacrificio, $this->vidaAtual - 1);
        $sacrificio = max(0, $sacrificio);

        $this->vidaAtual -= $sacrificio;
        $this->verificarSangueDemoniaco();

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou do Pacto Demoníaco! {$this->nome} sacrificou {$sacrificio} HP em vão!";
        }

        $danoBruto  = (int) round($sacrificio * self::MULTIPLICADOR_DANO_PACTO / 100);
        $defesaAlvo = $alvo->getDefesaEfetivaComIgnorePercentual(self::PORCENTAGEM_DEFESA_IGNORADA);
        $dano       = max(self::DANO_MINIMO, $danoBruto - $defesaAlvo);
        [$dano, $critico] = $this->rolarCritico($dano);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);

        $this->aplicarFrenesiSeAtivo($dano, self::PORCENTAGEM_FRENESI);

        $sufixoCritico = $critico ? ' 💥 CRÍTICO!' : '';

        return "💀 {$this->nome} selou o PACTO DEMONÍACO! Sacrificou {$sacrificio} HP próprio (HP atual: {$this->vidaAtual}) " .
               "e causou {$dano} de dano MASSIVO em {$alvo->getNome()}, ignorando " . self::PORCENTAGEM_DEFESA_IGNORADA .
               "% da defesa!{$sufixoCritico} HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }
}
