<?php

namespace Prometheus\Component\Contatos\Administrator\Dominio;

/**
 * Situação do contato: além de ativo e inativo (RD-10), o anonimizado (RD-04), que só se consulta e não volta.
 */
enum SituacaoDoContato: string
{
    case Ativo       = 'ativo';
    case Inativo     = 'inativo';
    case Anonimizado = 'anonimizado';
}
