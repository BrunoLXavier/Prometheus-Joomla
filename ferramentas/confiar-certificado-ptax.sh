#!/usr/bin/env bash
# Uso: ferramentas/confiar-certificado-ptax.sh
#      (dentro do contêiner joomla:6.2-php8.4-apache dos testes de integração, como root, depois do
#      preparar-integracao.sh)
# Emite um certificado descartável para localhost e o põe na confiança do sistema do contêiner, para o PtaxTest
# falar https com o servidor falso do serviço Olinda (testes/Integracao/servidor-ptax.php). O transporte cURL do
# Joomla fixa o CURLOPT_CAINFO no pacote de certificados dele, mas o libcurl do Debian também lê a pasta
# /etc/ssl/certs: o certificado entra lá, e nenhum arquivo do Joomla muda (ADR 0006). O certificado e a chave ficam
# em PASTA_CERTIFICADO (padrão /var/www/prometheus-teste-ptax), do www-data, que roda o PHPUnit. Só para o contêiner
# descartável do CI ou da nuvem.
set -euo pipefail

pasta="${PASTA_CERTIFICADO:-/var/www/prometheus-teste-ptax}"
mkdir -p "$pasta"
openssl req -x509 -newkey rsa:2048 -nodes -days 2 -subj '/CN=localhost' \
    -addext 'subjectAltName = DNS:localhost, IP:127.0.0.1' -addext 'basicConstraints = critical, CA:TRUE' \
    -keyout "$pasta/chave.pem" -out "$pasta/ca.pem" 2> /dev/null
cat "$pasta/ca.pem" "$pasta/chave.pem" > "$pasta/servidor.pem"
rm "$pasta/chave.pem"
chown -R www-data:www-data "$pasta"
chmod 600 "$pasta/servidor.pem"
cp "$pasta/ca.pem" /usr/local/share/ca-certificates/prometheus-teste-ptax.crt
update-ca-certificates > /dev/null 2>&1
echo "Certificado de teste da PTAX: ${pasta}/ca.pem, na confiança do sistema."
