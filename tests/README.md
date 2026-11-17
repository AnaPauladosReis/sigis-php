# Testes (tarefa 9.2)

`run.php` é um executor simples em PHP puro, sem Composer e sem
dependências além do PHP + `pdo_mysql` já usados pela aplicação. Cobre:

- Cálculo de vidas impactadas (`calcular_vidas`)
- Numeração do termo e virada de ano (`proximo_numero_termo`)
- Validação de CNPJ (`validar_cnpj`)
- Extensão do upload de evidência a partir do mime type (`extensao_por_mime`)
- Matriz de permissões por perfil (`pode`)
- Integração: saldo de estoque nunca fica negativo (`estoque_movimentar`),
  contra um banco de teste descartável (`sigis_test`), recriado do zero a
  cada execução a partir de `database/schema.sql` e apagado ao final.

## Como rodar

`tests/` e `database/` ficam fora da imagem Docker de produção
(`.dockerignore`), então o teste roda montando o repositório ao vivo no
container da aplicação, com as credenciais de root do banco (para
criar/derrubar o `sigis_test`):

```bash
source .env
docker compose run --rm -e DB_ROOT_PASS="$DB_ROOT_PASS" -v "$(pwd):/var/www/html" app php tests/run.php
```

Sai com código `0` se todos os testes passaram, `1` se algum falhou (para
uso em CI — tarefa 9.4).
