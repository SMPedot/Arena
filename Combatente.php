<?php

interface Combatente
{
    public function atacar(Personagem $alvo): string;
    public function defender(): string;
    public function usarHabilidade(int $opcao, Personagem $alvo): string;
}
