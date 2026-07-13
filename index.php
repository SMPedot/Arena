<?php

require_once __DIR__ . '/Excecao.php';
require_once __DIR__ . '/Efeito.php';
require_once __DIR__ . '/Combatente.php';
require_once __DIR__ . '/Personagem.php';
require_once __DIR__ . '/Merlin.php';
require_once __DIR__ . '/Kael.php';
require_once __DIR__ . '/Arthur.php';
require_once __DIR__ . '/Orion.php';
require_once __DIR__ . '/Lilith.php';

// ── Funções auxiliares ────────────────────────────────────────────────────────

function lerEntrada(string $prompt): string
{
    echo $prompt;
    $linha = fgets(STDIN);
    if ($linha === false) {
        throw new AcaoImpossivelException('Falha ao ler entrada.');
    }
    return trim($linha);
}

function limparTela(): void
{
    system('clear');
}

/**
 * Linha decorativa de largura fixa, sempre com texto ESTÁTICO (sem nenhum
 * dado dinâmico — nome de jogador, lista de efeitos, etc — embutido na
 * mesma linha). Por isso é sempre segura: não depende de contar caracteres
 * visuais corretamente, porque nunca precisa "fechar" um lado direito
 * alinhado a um conteúdo de tamanho imprevisível.
 *
 * Conteúdo de tamanho VARIÁVEL (nomes, listas de efeitos, descrições de
 * habilidade) é sempre exibido como uma linha simples indentada, sem caixa
 * fechando dos dois lados — assim ele nunca "quebra" um desenho de caixa,
 * seja qual for o tamanho do texto, se tem acento, ou se tem emoji.
 * (Esta versão também não depende da extensão mbstring/mb_strlen.)
 */
function linhaDecorativa(string $caractere = '=', int $largura = 56): string
{
    return str_repeat($caractere, $largura);
}

function exibirTitulo(): void
{
    echo "\n";
    echo linhaDecorativa('=') . "\n";
    echo "   ARENA DE COMBATE RPG\n";
    echo "   Programação Orientada a Objetos - PHP\n";
    echo linhaDecorativa('=') . "\n\n";
}

function exibirMenuPersonagens(): void
{
    echo linhaDecorativa('-') . "\n";
    echo "  ESCOLHA SEU PERSONAGEM\n";
    echo linhaDecorativa('-') . "\n\n";

    echo "  1) Merlin  - Maga dos Raios\n";
    echo "     Vida: 95  | Ataque: 22 | Defesa: 8\n";
    echo "     Energia: 90 | Recarga: 18/turno\n";
    echo "     Passiva: Condutor Arcano (acúmulo elétrico)\n\n";

    echo "  2) Kael    - Assassino das Sombras\n";
    echo "     Vida: 100 | Ataque: 26 | Defesa: 7\n";
    echo "     Energia: 65 | Recarga: 13/turno\n";
    echo "     Passiva: Mestre dos Venenos (veneno escala)\n\n";

    echo "  3) Arthur  - Cavaleiro da Lança\n";
    echo "     Vida: 122 | Ataque: 15 | Defesa: 16\n";
    echo "     Energia: 70 | Recarga: 15/turno\n";
    echo "     Passiva: Guardião (defesa cresce com dano)\n\n";

    echo "  4) Orion   - O Virtuoso dos Ventos\n";
    echo "     Vida: 95  | Ataque: 20 | Defesa: 10\n";
    echo "     Energia: 70 | Recarga: 14/turno\n";
    echo "     Passiva: Aljava de 4 flechas (4a flecha = critico)\n\n";

    echo "  5) Lilith  - Demônia Sanguinária\n";
    echo "     Vida: 95  | Ataque: 22 | Defesa: 9\n";
    echo "     Energia: 70 | Recarga: 18/turno\n";
    echo "     Passiva: Sangue Demoníaco (+ataque <50% HP)\n\n";

    echo linhaDecorativa('-') . "\n\n";
}

function criarPersonagem(int $opcao, string $nomeJogador): Personagem
{
    return match ($opcao) {
        1 => new Merlin($nomeJogador),
        2 => new Kael($nomeJogador),
        3 => new Arthur($nomeJogador),
        4 => new Orion($nomeJogador),
        5 => new Lilith($nomeJogador),
        default => throw new EntradaInvalidaException((string) $opcao, 'Escolha entre 1 e 5.')
    };
}

function selecionarPersonagem(string $jogador): Personagem
{
    while (true) {
        exibirMenuPersonagens();
        try {
            $nome = lerEntrada("  {$jogador}, qual é o seu nome? ");
            if (trim($nome) === '') {
                throw new EntradaInvalidaException('', 'O nome não pode ser vazio.');
            }
            $opcao = (int) lerEntrada("  {$jogador}, escolha seu personagem (1-5): ");
            return criarPersonagem($opcao, $nome);
        } catch (EntradaInvalidaException $e) {
            echo "\n  [!] " . $e->getMessage() . "\n\n";
        }
    }
}

/**
 * Exibe os dados de UM personagem como um "cartão" simples — sem caixa
 * fechando à direita. Nome, tipo e lista de efeitos podem ter qualquer
 * tamanho (acentos, emojis nas mensagens de efeito, etc.) sem nunca
 * desalinhar nada, porque nenhuma linha aqui depende de calcular o
 * tamanho visual de um texto pra fechar uma borda depois dele.
 */
function exibirCardPersonagem(Personagem $p): void
{
    echo "  {$p->getNome()}  ({$p->getTipo()})\n";
    echo "  HP  {$p->barraVida()}  {$p->getVida()}/{$p->getVidaMaxima()}\n";
    echo "  EN  {$p->barraEnergia()}  {$p->getEnergia()}/{$p->getEnergiaMaxima()}\n";

    $efeitos = $p->listarEfeitosAtivos();
    if ($efeitos !== '') {
        echo "  Efeitos: {$efeitos}\n";
    }
}

function exibirStatusCombate(Personagem $p1, Personagem $p2, int $turno): void
{
    echo "\n" . linhaDecorativa('=') . "\n";
    echo "  TURNO {$turno}\n";
    echo linhaDecorativa('=') . "\n\n";

    exibirCardPersonagem($p1);
    echo "\n" . linhaDecorativa('-') . "\n\n";
    exibirCardPersonagem($p2);

    echo "\n" . linhaDecorativa('=') . "\n\n";
}

function exibirMenuAcoes(Personagem $personagem): void
{
    echo "  --- Ações disponíveis ---\n";
    echo "  1. Atacar\n";
    echo "  2. Defender\n";
    foreach ($personagem->getHabilidades() as $num => $desc) {
        echo "  " . ($num + 2) . ". Habilidade: {$desc}\n";
    }
    echo "\n";
}

function executarAcao(Personagem $ativo, Personagem $alvo): string
{
    while (true) {
        exibirMenuAcoes($ativo);
        try {
            $opcao = (int) lerEntrada("  {$ativo->getNome()}, escolha sua ação: ");

            if ($opcao === 1) {
                return $ativo->atacar($alvo);
            } elseif ($opcao === 2) {
                return $ativo->defender();
            } else {
                $habilidadeOpcao = $opcao - 2;
                if ($habilidadeOpcao < 1) {
                    throw new EntradaInvalidaException((string) $opcao, 'Opção inválida.');
                }
                return $ativo->usarHabilidade($habilidadeOpcao, $alvo);
            }
        } catch (EnergiaInsuficienteException $e) {
            echo "\n  [!] " . $e->getMessage() . " Escolha outra ação.\n\n";
        } catch (EntradaInvalidaException $e) {
            echo "\n  [!] " . $e->getMessage() . "\n\n";
        } catch (AcaoImpossivelException $e) {
            echo "\n  [!] " . $e->getMessage() . "\n\n";
        }
    }
}

function exibirResumoFinal(Personagem $vencedor, Personagem $perdedor, int $turnos): void
{
    limparTela();
    echo "\n" . linhaDecorativa('=') . "\n";
    echo "   FIM DE JOGO!\n";
    echo linhaDecorativa('=') . "\n\n";
    echo "  Vencedor : {$vencedor->getNome()} ({$vencedor->getTipo()})\n";
    echo "  Derrotado: {$perdedor->getNome()} ({$perdedor->getTipo()})\n";
    echo "  Turnos   : {$turnos}\n";
    echo "  HP final : {$vencedor->getVida()}/{$vencedor->getVidaMaxima()}\n\n";
    echo linhaDecorativa('=') . "\n\n";
}

// ── Fluxo principal ───────────────────────────────────────────────────────────

limparTela();
exibirTitulo();

echo "  Pressione ENTER para começar...";
fgets(STDIN);

// Seleção de personagens
limparTela();
exibirTitulo();
echo "  === JOGADOR 1 ===\n\n";
$jogador1 = selecionarPersonagem('Jogador 1');

limparTela();
exibirTitulo();
echo "  === JOGADOR 2 ===\n\n";
$jogador2 = selecionarPersonagem('Jogador 2');

// Início do combate
$turno       = 1;
$logCombate  = [];
$jogadores   = [$jogador1, $jogador2];
$indiceAtivo = 0; // Jogador 1 sempre começa

while ($jogador1->estaVivo() && $jogador2->estaVivo()) {
    $ativo = $jogadores[$indiceAtivo];
    $alvo  = $jogadores[1 - $indiceAtivo];

    limparTela();
    exibirStatusCombate($jogador1, $jogador2, $turno);

    // Processa efeitos do personagem ativo
    $msgsEfeitos = $ativo->processarEfeitos();
    foreach ($msgsEfeitos as $msg) {
        echo "  {$msg}\n";
        $logCombate[] = "Turno {$turno}: {$msg}";
    }

    if (!$ativo->estaVivo()) {
        break;
    }

    // Verifica inatividade
    if ($ativo->estaInativo()) {
        $msgInativo = "  {$ativo->getNome()} está INATIVO este turno e não pode agir!\n";
        echo $msgInativo;
        $logCombate[] = "Turno {$turno}: {$ativo->getNome()} ficou inativo.";
        $ativo->consumirInatividade();
        $ativo->regenerarEnergia();
        lerEntrada("\n  Pressione ENTER para continuar...");
        $turno++;
        $indiceAtivo = 1 - $indiceAtivo;
        continue;
    }

    echo "  --- Vez de {$ativo->getNome()} ({$ativo->getTipo()}) ---\n\n";

    $resultado = executarAcao($ativo, $alvo);
    echo "\n  >> {$resultado}\n";
    $logCombate[] = "Turno {$turno}: {$resultado}";

    $ativo->regenerarEnergia();

    lerEntrada("\n  Pressione ENTER para continuar...");
    $turno++;

    // Habilidades como Sede de Sangue (Lilith) e Instinto Sombrio (Kael)
    // concedem um turno extra: o mesmo jogador age novamente, sem passar a vez.
    if ($ativo->consumirTurnoExtra() && $ativo->estaVivo() && $alvo->estaVivo()) {
        echo "\n  ** {$ativo->getNome()} ganhou um turno extra!\n";
        $logCombate[] = "Turno {$turno}: {$ativo->getNome()} ganhou um turno extra e age novamente.";
        lerEntrada("\n  Pressione ENTER para continuar...");
        continue; // mantém o mesmo $indiceAtivo
    }

    $indiceAtivo = 1 - $indiceAtivo;
}

// Determina vencedor
$vencedor = $jogador1->estaVivo() ? $jogador1 : $jogador2;
$perdedor = $jogador1->estaVivo() ? $jogador2 : $jogador1;

exibirResumoFinal($vencedor, $perdedor, $turno - 1);

// Log completo da batalha
echo "  --- LOG COMPLETO DA BATALHA ---\n\n";
foreach ($logCombate as $entrada) {
    echo "  {$entrada}\n";
}
echo "\n";
