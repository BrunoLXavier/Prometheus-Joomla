<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

/**
 * Semente de um componente do Prometheus (domínios, moedas, parâmetros, termos), que a classe Extension do componente
 * implementa. O script do pacote a chama uma vez, depois que o componente foi instalado; se ela lança exceção, o
 * script avisa e chama de novo na instalação seguinte. Por isso é idempotente pelo código estável de cada item: o que
 * já existe fica como o Administrador deixou.
 */
interface SementeDoComponente
{
    public function semear(): void;
}
