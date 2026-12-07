# Migrações do banco

Toda alteração feita no banco (phpMyAdmin, Hostinger, etc) deve ser salva aqui
como um arquivo `.sql` numerado, nesta pasta.

## Por quê

Sem isso, o banco de produção passa a ter um estado que ninguém sabe reproduzir.
Com os arquivos aqui, você consegue:

- recriar o banco do zero em um ambiente de teste;
- saber exatamente o que já foi aplicado em produção;
- voltar atrás se algo der errado.

## Convenção de nomes

```
001_descricao_curta.sql
002_outra_alteracao.sql
```

Nunca edite um arquivo já aplicado em produção: crie o próximo número.

## Regras de ouro

1. **Backup antes** de qualquer `ALTER TABLE`.
2. Só mudanças **aditivas**: coluna nova com `DEFAULT` ou `NULL`.
3. `DROP` / `RENAME` de coluna só em um deploy separado, semanas depois.
4. Rodar sempre primeiro no banco de teste.
