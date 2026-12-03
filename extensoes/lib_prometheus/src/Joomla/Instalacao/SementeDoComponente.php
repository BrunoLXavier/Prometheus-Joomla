<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

/**
 * Semente de um componente do Prometheus (domínios, moedas, parâmetros, termos), que a classe Extension do componente
 * implementa. O script do pacote a chama em toda instalação e atualização, depois de instalar o componente; se ela
 * lança exceção, o script avisa. Por isso é idempotente pelo código estável de cada item: só cria o que falta, e o
 * que já existe fica como o Administrador deixou. Também não recria o que o Administrador excluiu definitivamente:
 * a semente anota os códigos já semeados e só cria código nunca semeado.
 */
interface SementeDoComponente
{
    public function semear(): void;
}
