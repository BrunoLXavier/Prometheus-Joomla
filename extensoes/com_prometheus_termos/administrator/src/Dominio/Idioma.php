<?php

namespace Prometheus\Component\Termos\Administrator\Dominio;

/**
 * Idiomas da interface (RR-05). O pt-BR é o da documentação e o de queda (RF-I18N-003).
 */
final class Idioma
{
    public const PT_BR = 'pt-BR';

    /**
     * Idioma => sufixo das colunas e dos campos (termo_pt_br, sinonimos_en_us).
     */
    public const TODOS = ['pt-BR' => 'pt_br', 'en-US' => 'en_us', 'es-ES' => 'es_es'];
}
