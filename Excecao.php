<?php

class EnergiaInsuficienteException extends RuntimeException
{
    public function __construct(string $habilidade, int $custo, int $energiaAtual)
    {
        parent::__construct(
            "Energia insuficiente para usar '{$habilidade}'! Custo: {$custo} | Sua energia: {$energiaAtual}"
        );
    }
}

class EntradaInvalidaException extends RuntimeException
{
    public function __construct(string $entrada, string $contexto = '')
    {
        $msg = "Entrada inválida: '{$entrada}'.";
        if ($contexto !== '') {
            $msg .= " {$contexto}";
        }
        parent::__construct($msg);
    }
}

class AcaoImpossivelException extends RuntimeException
{
    public function __construct(string $motivo)
    {
        parent::__construct("Ação impossível: {$motivo}");
    }
}
