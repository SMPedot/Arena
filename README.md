# ⚔️ Arena de Combate RPG

Jogo de combate por turnos via terminal, desenvolvido em PHP com Programação Orientada a Objetos.

## Como executar

```bash
php index.php
```

> Requer PHP 8.1 ou superior.

---

## Regras do jogo

### Turno e Round

- **Turno** — uma única ação de um personagem.
- **Round** — um ciclo completo de combate (normalmente 1 turno de cada jogador).
- Algumas habilidades concedem **turnos extras**: o mesmo jogador age de novo antes de passar a vez.

### Ações disponíveis por turno

Cada jogador escolhe **uma** das seguintes ações:

1. **Atacar** — ataque básico direto, sem custo de energia.
2. **Defender** — aumenta a própria defesa em +10 até o próximo turno.
3. **Habilidade 1, 2 ou Supremo** — habilidades específicas do personagem, com custo de energia.

### Condição de vitória

A batalha termina quando os pontos de vida de um dos personagens chegam a zero. O outro jogador é declarado vencedor.

### Defesa e dano

- A **Defesa** reduz o dano recebido por ataques normais.
- **Dano puro** ignora a Defesa do alvo.
- Algumas habilidades **ignoram um percentual** da Defesa (ex: 40%, 50%, 60%).

### Energia

- Toda habilidade custa energia.
- A energia se **regenera automaticamente** no final de cada turno.
- Se não houver energia suficiente, a habilidade não pode ser usada e o jogador escolhe outra ação.

---

## Personagens

### ⚡ Merlin — Maga dos Raios

| Atributo | Valor |
|---|---|
| Vida | 95 |
| Ataque | 22 |
| Defesa | 9 |
| Energia | 90 (recarga 18/turno) |

**Passiva — Condutor Arcano**
Cada uso de habilidade (ou ataque básico) soma 1 acúmulo de eletricidade, máximo 3. Ao atingir 3 acúmulos, o próximo golpe causa +14 de dano e os acúmulos são consumidos. A passiva é acionada **antes** do cálculo de dano, então se a própria habilidade que completa o 3º acúmulo for uma das três abaixo, o bônus se aplica ao golpe dessa mesma habilidade.

**Habilidades:**

| # | Nome | Custo | Efeito |
|---|---|---|---|
| 1 | Raio Cortante | 25 | 28 de dano + reduz a Defesa do alvo em 6 por **1 round** |
| 2 | Descarga Elétrica | 28 | 33 de dano puro |
| 3 (Supremo) | Tempestade de Raios | 75 | 25 de dano + alvo fica **INATIVO por 1 round** (perde exatamente 1 ação) |

> **Nota sobre o debuff de Raio Cortante:** a redução de Defesa dura 1 round, ou seja, o efeito só é decrementado no turno da própria Merlin, não no turno do alvo — garantindo que o debuff esteja ativo no próximo ataque dela.

---

### 🗡️ Kael — Assassino das Sombras

| Atributo | Valor |
|---|---|
| Vida | 100 |
| Ataque | 26 |
| Defesa | 7 |
| Energia | 65 (recarga 15/turno) |

**Passiva — Mestre dos Venenos**
O veneno escala em acúmulos, máximo 5. Cada acúmulo causa **2 de dano por turno** (teto de 10 de dano/turno com 5 acúmulos). Reaplicar via Lâmina Envenenada adiciona 1 acúmulo e renova a duração para 3 rounds.

**Habilidades:**

| # | Nome | Custo | Efeito |
|---|---|---|---|
| 1 | Lâmina Envenenada | 24 | 29 de dano + aplica 1 acúmulo de veneno (2 dano/turno por acúmulo, teto 10) |
| 2 | Golpe Duplo | 26 | 2 ataques de 19 de dano, ignorando 60% da Defesa + **+1 de dano por golpe** para cada acúmulo de veneno no alvo |
| 3 (Supremo) | Instinto Sombrio | 45 | Ganha **2 cargas de esquiva** (50% de chance cada, sem expirar por tempo) + próximo ataque causa +15 de dano. **Joga novamente.** |

> **Cargas de esquiva:** não expiram com o tempo — só são consumidas quando uma esquiva é bem-sucedida (50% de chance por tentativa). A carga permanece intacta se a rolagem falhar.

---

### 🛡️ Arthur — Cavaleiro da Lança

| Atributo | Valor |
|---|---|
| Vida | 122 |
| Ataque | 15 |
| Defesa | 16 |
| Energia | 70 (recarga 15/turno) |

**Passiva — Guardião**
Sempre que Arthur recebe dano, acumula 1 ponto de Resiliência (máximo 5). Cada ponto aumenta permanentemente sua Defesa base em +1 (até +5 de Defesa extra ao longo da batalha). O bônus do Guardião e o do Juramento do Cavaleiro **não se somam**: apenas o maior dos dois é aplicado, evitando um teto de Defesa matematicamente intransponível.

**Habilidades:**

| # | Nome | Custo | Efeito |
|---|---|---|---|
| 1 | Golpe de Escudo | 25 | 19 de dano + reduz a Defesa do alvo em 5 por **1 round** |
| 2 | Investida de Lança | 30 | 24 de dano puro |
| 3 (Supremo) | Juramento do Cavaleiro | 70 | Recupera 30 HP e ganha +12 de Defesa por 2 turnos |

> **Nota sobre o debuff de Golpe de Escudo:** assim como o Raio Cortante de Merlin, a redução de Defesa dura 1 round — é decrementada no turno de Arthur, não no turno do alvo.

---

### 🏹 Orion — O Virtuoso dos Ventos

| Atributo | Valor |
|---|---|
| Vida | 95 |
| Ataque | 20 |
| Defesa | 10 |
| Energia | 70 (recarga 14/turno) |

**Passiva — Aljava de 4 Flechas**
Orion começa cada batalha com uma aljava de 4 flechas. O ataque básico e o Tiro Perfurante consomem 1 flecha cada. A **4ª flecha de cada sequência** (quando a aljava chega a zero) é sempre um **CRÍTICO MAGNÍFICO (2x de dano)**. Ao usar O Ato Final, o próximo disparo causa 3x de dano.

**Habilidades:**

| # | Nome | Custo | Efeito |
|---|---|---|---|
| 1 | Recarregar | 0 | Restaura todas as 4 flechas da aljava. O buff do Ato Final é perdido ao recarregar. |
| 2 | Passos Leves | 20 | +8 de Defesa por 1 turno e recarrega 2 flechas |
| 3 | Tiro Perfurante | 35 | 28 de dano ignorando 40% da Defesa. Consome 1 flecha. |
| 4 (Supremo) | O Ato Final | 50 | Força a aljava para a última flecha — o próximo disparo causa **3x de dano**. **Age novamente.** |

> **Estratégia central:** gerencie a aljava para garantir que a 4ª flecha caia em um Tiro Perfurante ou ataque básico estratégico. Use O Ato Final para potencializar o crítico de 2x para 3x.

---

### 😈 Lilith — Demônia Sanguinária

| Atributo | Valor |
|---|---|
| Vida | 95 |
| Ataque | 23 |
| Defesa | 9 |
| Energia | 70 (recarga 18/turno) |

**Passiva — Sangue Demoníaco**
Ao cair abaixo de 50% da vida máxima (por qualquer motivo, incluindo o próprio Pacto Demoníaco), Lilith ganha **+4 de Ataque permanente**, uma única vez por batalha.

**Habilidades:**

| # | Nome | Custo | Efeito |
|---|---|---|---|
| 1 | Sede de Sangue | 28 | Ganha **3 cargas de Frenesi** (cura 50% do dano causado por ataque, máx. 5 cargas) e **+6% de chance crítica permanente** (máx. 4 acúmulos = 24%). **Joga novamente.** |
| 2 | Lâmina Sombria | 25 | 36 de dano puro |
| 3 (Supremo) | Pacto Demoníaco | 50 | Sacrifica 50% da vida atual (nunca abaixo de 1 HP), causa dano equivalente a **95% da vida sacrificada**, ignorando 35% da Defesa do alvo |

> **Frenesi (cargas):** funciona por cargas, não por tempo. Cada ataque que acerta e tem Frenesi ativo consome 1 carga e cura Lilith em 50% do dano causado naquele golpe.
>
> **Instinto Sanguinário (crítico):** a cada uso de Sede de Sangue, Lilith acumula +6% de chance crítica permanente (máx. 24% com 4 acúmulos). Em caso de crítico, o dano é multiplicado por 1,5x.

---

## Estrutura do projeto

```
arena-combate-rpg/
├── index.php       — Ponto de entrada e loop principal do jogo
├── Combatente.php  — Interface: atacar(), defender(), usarHabilidade()
├── Personagem.php  — Classe abstrata base com toda a lógica compartilhada
├── Efeito.php      — Representa efeitos temporários e por cargas
├── Excecao.php     — Exceções personalizadas do jogo
├── Merlin.php      — Maga dos Raios
├── Kael.php        — Assassino das Sombras
├── Arthur.php      — Cavaleiro da Lança
├── Orion.php       — O Virtuoso dos Ventos
└── Lilith.php      — Demônia Sanguinária
```

---

## Mecânicas avançadas implementadas

### Efeitos por cargas (vs. efeitos por tempo)
Esquiva do Kael e Frenesi da Lilith funcionam por **cargas**, não por número de turnos. Uma carga só é consumida quando o efeito é ativado com sucesso (esquiva bem-sucedida ou cura via Frenesi). Cargas de esquiva que falham na rolagem permanecem intactas.

### Decaimento de debuffs no turno do aplicador
Debuffs de redução de Defesa (Raio Cortante de Merlin e Golpe de Escudo de Arthur) têm sua duração decrementada no início do **turno de quem os aplicou**, não no turno do alvo. Isso garante que o debuff sobreviva até o próximo ataque do personagem que o aplicou — evitando que o efeito expire silenciosamente antes de ser aproveitado.

### Inatividade por round
"Inativo por 1 round" significa que o alvo perde exatamente **1 ação sua**, independentemente de quantos turnos outros personagens deram enquanto isso. A duração é decrementada somente quando o turno do alvo é de fato perdido.

### Turno extra
Sede de Sangue (Lilith), Instinto Sombrio (Kael) e O Ato Final (Orion) concedem um turno extra imediatamente após o uso: o mesmo jogador age de novo antes de passar a vez ao oponente.

### Passiva Guardião (Arthur) — sem empilhamento com Juramento
Arthur tem dois bônus defensivos possíveis: o Guardião (permanente, até +5) e o Juramento (temporário, +12). Para evitar que se somem a valores intransponíveis, o cálculo de defesa efetiva de Arthur usa apenas o **maior dos dois**, nunca a soma.