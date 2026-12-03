<?php

namespace Prometheus\Component\Termos\Administrator\Dominio;

/**
 * Gravação de termo recusada (RF-I18N-006): sinônimo sem letra ou longo demais, ou texto que usa um sinônimo proibido
 * do dicionário em vigor. A camada MVC traduz o código numa chave de idioma.
 */
final class TermoRecusado extends \DomainException
{
    public const SINONIMO_SEM_LETRA = 'sinonimo_sem_letra';
    public const SINONIMO_LONGO     = 'sinonimo_longo';
    public const USA_SINONIMO       = 'usa_sinonimo';

    /**
     * @param   string  $codigo   Um dos códigos acima.
     * @param   string  $idioma   Idioma do texto ou do sinônimo.
     * @param   string  $palavra  O sinônimo em causa.
     * @param   string  $termo    O termo a usar no lugar dele (USA_SINONIMO).
     */
    public function __construct(
        public readonly string $codigo,
        public readonly string $idioma,
        public readonly string $palavra,
        public readonly string $termo = ''
    ) {
        parent::__construct($codigo);
    }
}
