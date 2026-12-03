# Usado por comparar-nucleo.sh. Entradas: a lista do pacote oficial e a da
# instalação, com linhas "soma<TAB>caminho". Saída 1 se houver diferença.

# Pasta própria da extensão a que o caminho pertence, pelas convenções de
# instalação do Joomla; vazio se o caminho não fica numa pasta de extensão.
function raiz_da_extensao(caminho,    p, n) {
    n = split(caminho, p, "/")
    if (p[1] == "administrator" || p[1] == "api") {
        if (p[2] ~ /^(components|modules|templates|language)$/ && n > 3) return p[1] "/" p[2] "/" p[3]
        if (p[2] == "manifests") return n > 4 ? p[1] "/" p[2] "/" p[3] "/" p[4] : caminho
        return ""
    }
    if (p[1] ~ /^(components|modules|templates|language|libraries)$/ && n > 2) return p[1] "/" p[2]
    if (p[1] == "plugins" && n > 3) return p[1] "/" p[2] "/" p[3]
    if (p[1] == "media" && p[2] == "templates" && n > 4) return p[1] "/" p[2] "/" p[3] "/" p[4]
    if (p[1] == "media" && n > 2) return p[1] "/" p[2]
    return ""
}

# Arquivo de idioma de extensão dentro de uma pasta de idioma do núcleo.
function idioma_de_extensao(caminho) {
    return caminho ~ /^((administrator|api)\/)?language\/[^\/]+\/[^\/]+\.ini$/
}

function guardar_pastas(caminho,    p, n, i, pasta) {
    n = split(caminho, p, "/")
    pasta = p[1]
    if (n > 1) pasta_oficial[pasta] = 1
    for (i = 2; i < n; i++) {
        pasta = pasta "/" p[i]
        pasta_oficial[pasta] = 1
    }
}

function listar(titulo, lista, n,    i) {
    printf "%s (%d):\n", titulo, n
    for (i = 1; i <= n; i++) print "  " lista[i]
}

FNR == NR {
    oficial[$2] = $1
    ordem[++n_oficial] = $2
    guardar_pastas($2)
    next
}

{
    if ($2 in oficial) {
        if (oficial[$2] != $1) alterados[++n_alterados] = $2
        visto[$2] = 1
        next
    }
    raiz = raiz_da_extensao($2)
    if (raiz != "" && !(raiz in pasta_oficial) && !(raiz in oficial)) {
        if (!(raiz in extensao)) extensoes[++n_extensoes] = raiz
        extensao[raiz] = 1
    } else if (idioma_de_extensao($2)) {
        n_idiomas++
    } else {
        sobrando[++n_sobrando] = $2
    }
}

END {
    for (i = 1; i <= n_oficial; i++) if (!(ordem[i] in visto)) faltando[++n_faltando] = ordem[i]
    listar("Alterados", alterados, n_alterados)
    listar("Faltando", faltando, n_faltando)
    listar("Sobrando em pastas do núcleo", sobrando, n_sobrando)
    listar("Pastas de extensões que não são do núcleo, ignoradas", extensoes, n_extensoes)
    printf "Arquivos de idioma de extensões nas pastas de idioma do núcleo, ignorados: %d\n", n_idiomas + 0
    total = n_alterados + n_faltando + n_sobrando
    if (total == 0) {
        print "Resultado: núcleo intocado."
        exit 0
    }
    printf "Resultado: %d diferença(s) no núcleo.\n", total
    exit 1
}
