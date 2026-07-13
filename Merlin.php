<?php

require_once __DIR__ . '/Personagem.php';

class Merlin extends Personagem
{
    private const CUSTO_RAIO_CORTANTE      = 25;
    private const CUSTO_DESCARGA_ELETRICA  = 28;
    private const CUSTO_TEMPESTADE_RAIOS   = 75;
    private const DANO_RAIO_CORTANTE       = 28;
    private const DANO_DESCARGA_ELETRICA   = 33;
    private const DANO_TEMPESTADE          = 25;
    private const REDUCAO_DEFESA_RAIO      = 6;
    private const DURACAO_REDUCAO_RAIO     = 2; // dura 1 round completo (decrementa no turno do alvo)
    private const DURACAO_INATIVO_SUPREMO_ROUNDS = 1; // 1 round = o alvo perde exatamente 1 ação sua

    // Passiva — Condutor Arcano
    private const MAX_ACUMULOS_ELETRICIDADE = 3;
    private const BONUS_DANO_CONDUTOR       = 14;

    public function __construct(string $nome)
    {
        parent::__construct(
            nome:           $nome,
            tipo:           'Maga dos Raios',
            vida:           95,
            ataque:         22,
            defesa:         9,
            energiaMaxima:  90,
            recargaEnergia: 18
        );
    }

    public function getHabilidades(): array
    {
        return [
            1 => 'Raio Cortante       (Custo: ' . self::CUSTO_RAIO_CORTANTE . ' energia) - Dano + reduz defesa do oponente por 1 round',
            2 => 'Descarga Elétrica   (Custo: ' . self::CUSTO_DESCARGA_ELETRICA . ' energia) - Dano puro elevado',
            3 => '[SUPREMO] Tempestade de Raios (Custo: ' . self::CUSTO_TEMPESTADE_RAIOS . ' energia) - Dano + oponente fica inativo por ' . self::DURACAO_INATIVO_SUPREMO_ROUNDS . ' round',
        ];
    }

    /**
     * Passiva: Condutor Arcano.
     * Cada uso de habilidade soma 1 acúmulo. Ao atingir o máximo,
     * o próximo golpe (ataque básico ou habilidade) recebe bônus de dano
     * e os acúmulos são consumidos.
     */
    private function ganharAcumuloEletricidade(): void
    {
        $this->acumulosPassiva++;
        if ($this->acumulosPassiva >= self::MAX_ACUMULOS_ELETRICIDADE) {
            $this->acumulosPassiva = 0;
            $this->adicionarEfeito(new Efeito(Efeito::TIPO_BONUS_DANO_PROXIMO, 1, self::BONUS_DANO_CONDUTOR));
        }
    }

    // Sobrescreve o ataque básico para também contar para o Condutor Arcano
    public function atacar(Personagem $alvo): string
    {
        if ($alvo->tentarEsquivarCarga(50)) {
            $this->ganharAcumuloEletricidade();
            return "{$alvo->getNome()} esquivou do ataque de {$this->nome}!";
        }

        // A passiva é acionada ANTES do cálculo de dano: se esta ação for
        // o 3º acúmulo, o bônus de +10 já se aplica a ela mesma ("na hora"),
        // em vez de ficar disponível só para o próximo golpe.
        $this->ganharAcumuloEletricidade();

        $defesaAlvo = $alvo->getDefesaEfetiva();
        $dano       = max(self::DANO_MINIMO, $this->ataque - $defesaAlvo);
        $dano       = $this->consumirBonusDanoProximo($dano);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);

        return "⚡ {$this->nome} atacou {$alvo->getNome()} causando {$dano} de dano! HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }

    public function usarHabilidade(int $opcao, Personagem $alvo): string
    {
        return match ($opcao) {
            1 => $this->raioCortante($alvo),
            2 => $this->descargaEletrica($alvo),
            3 => $this->tempestadeDeRaios($alvo),
            default => throw new EntradaInvalidaException((string) $opcao, 'Escolha entre 1, 2 ou 3.')
        };
    }

    private function raioCortante(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_RAIO_CORTANTE, 'Raio Cortante');

        // Passiva acionada ANTES do cálculo de dano (efeito imediato).
        $this->ganharAcumuloEletricidade();

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou do Raio Cortante!";
        }

        $defesaAlvo = $alvo->getDefesaEfetiva();
        $dano       = max(self::DANO_MINIMO, self::DANO_RAIO_CORTANTE - $defesaAlvo);
        $dano       = $this->consumirBonusDanoProximo($dano);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);
        $alvo->adicionarEfeito(new Efeito(Efeito::TIPO_DEFESA_RED, self::DURACAO_REDUCAO_RAIO, self::REDUCAO_DEFESA_RAIO));

        return "⚡ {$this->nome} usou Raio Cortante em {$alvo->getNome()} causando {$dano} de dano e reduzindo " .
               self::REDUCAO_DEFESA_RAIO . " de defesa por 1 round! HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }

    private function descargaEletrica(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_DESCARGA_ELETRICA, 'Descarga Elétrica');

        // Passiva acionada ANTES do cálculo de dano (efeito imediato).
        $this->ganharAcumuloEletricidade();

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou da Descarga Elétrica!";
        }

        $defesaAlvo = $alvo->getDefesaEfetiva();
        $dano       = max(self::DANO_MINIMO, self::DANO_DESCARGA_ELETRICA - $defesaAlvo);
        $dano       = $this->consumirBonusDanoProximo($dano);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);

        return "⚡ {$this->nome} usou Descarga Elétrica em {$alvo->getNome()} causando {$dano} de dano! " .
               "HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }

    private function tempestadeDeRaios(Personagem $alvo): string
    {
        $this->consumirEnergia(self::CUSTO_TEMPESTADE_RAIOS, 'Tempestade de Raios');

        // Passiva acionada ANTES do cálculo de dano: se este uso completar
        // o 3º acúmulo, o bônus de +10 já se aplica a este próprio golpe.
        $this->ganharAcumuloEletricidade();

        if ($alvo->tentarEsquivarCarga(50)) {
            return "{$alvo->getNome()} esquivou da Tempestade de Raios!";
        }

        $defesaAlvo = $alvo->getDefesaEfetiva();
        $dano       = max(self::DANO_MINIMO, self::DANO_TEMPESTADE - $defesaAlvo);
        $dano       = $this->consumirBonusDanoProximo($dano);
        $dano       = $alvo->aplicarAmplificacaoDano($dano);
        $alvo->receberDano($dano);
        $alvo->adicionarEfeito(new Efeito(Efeito::TIPO_INATIVO, self::DURACAO_INATIVO_SUPREMO_ROUNDS));

        return "🌩 {$this->nome} desencadeou a TEMPESTADE DE RAIOS! {$alvo->getNome()} sofreu {$dano} de dano e " .
               "ficará INATIVO por " . self::DURACAO_INATIVO_SUPREMO_ROUNDS . " round! HP de {$alvo->getNome()}: {$alvo->getVida()}.";
    }
}
