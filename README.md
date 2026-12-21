# 💰 MoneyFlow

<p align="center">
  <strong>Controle suas finanças de forma simples, moderna e inteligente.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Status-Em%20Desenvolvimento-yellow?style=for-the-badge" alt="Em desenvolvimento">
  <img src="https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Tailwind%20CSS-Styling-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS">
</p>

---

## 📖 Sobre o projeto

O **MoneyFlow** é um projeto pessoal de controle financeiro que estou desenvolvendo utilizando a abordagem **Vibe Coding**, com auxílio de inteligência artificial para planejar, construir, testar e aprimorar funcionalidades.

A ideia é criar um sistema que facilite o gerenciamento de receitas, despesas e organização financeira, oferecendo uma interface moderna, intuitiva e responsiva.

Mais do que desenvolver uma aplicação, este projeto também é uma oportunidade de aprendizado, experimentação e evolução na área de desenvolvimento web.

🚧 **O MoneyFlow ainda está em desenvolvimento e recebe melhorias continuamente.**

## 🚀 Funcionalidades

- [x] Dashboard financeiro.
- [x] Visualização do saldo financeiro.
- [x] Resumo de receitas e despesas.
- [x] Cadastro e gerenciamento de transações.
- [x] Listagem de transações por data.
- [x] Gerenciamento de categorias.
- [x] Categorias de receitas e despesas.
- [x] Cores automáticas para categorias.
- [x] Ícones Lucide definidos automaticamente.
- [x] Interface responsiva.
- [x] Balanço financeiro.
- [x] Visualização de receitas e despesas acumuladas.
- [x] Relatórios financeiros.
- [x] Gráficos para análise financeira.
- [x] Visualização de despesas por categoria.
- [x] Melhorias na experiência do usuário (UX/UI).
- [x] Autenticação e gerenciamento de sessões.
- [x] Proteção CSRF nos formulários.
- [x] Encerramento seguro de sessão.
<<<<<<< HEAD
- [x] Melhorias na segurança da aplicação.
- [ ] Configuração de credenciais por variáveis de ambiente.
=======
- [x] Configuração das credenciais por variáveis de ambiente (`.env`).
- [x] Proteção do arquivo `.env` contra acesso direto e envio ao Git.
- [x] Remoção do script de criação manual do usuário de teste.
- [x] Melhorias na segurança da aplicação.
>>>>>>> 158e2bb (seguranca: remover usuario de teste e adicionar configuracao de ambiente)
- [ ] Otimizações de desempenho.
- [ ] Novas funcionalidades financeiras.

## 🛠️ Tecnologias utilizadas

| Tecnologia | Utilização |
|---|---|
| PHP | Back-end e regras de negócio |
| MySQL | Banco de dados |
| Tailwind CSS | Estilização da interface |
| JavaScript | Interatividade |
| Lucide Icons | Ícones |
| Chart.js | Gráficos e visualização de dados |

## 🔒 Segurança

<<<<<<< HEAD
O MoneyFlow também está passando por melhorias relacionadas à segurança da aplicação.
=======
O MoneyFlow também está recebendo melhorias relacionadas à segurança da aplicação.
>>>>>>> 158e2bb (seguranca: remover usuario de teste e adicionar configuracao de ambiente)

Entre as implementações realizadas estão:

- Autenticação e controle de acesso às páginas.
<<<<<<< HEAD
- Gerenciamento de sessões.
- Proteção CSRF nos formulários.
- Validação de requisições POST.
- Encerramento seguro de sessões.
- Separação da lógica de autenticação em arquivo próprio.

Outras melhorias de segurança estão planejadas para as próximas etapas do desenvolvimento.
=======
- Gerenciamento e encerramento seguro de sessões.
- Proteção CSRF nos formulários e requisições POST.
- Separação das credenciais do banco de dados em variáveis de ambiente.
- Arquivo `.env` excluído do Git por meio do `.gitignore`.
- Bloqueio de acesso direto ao `.env` pelo Apache.
- Remoção do script utilizado para criar manualmente o usuário de teste.
>>>>>>> 158e2bb (seguranca: remover usuario de teste e adicionar configuracao de ambiente)

## 🤖 Desenvolvimento com Vibe Coding

O projeto está sendo construído com a metodologia **Vibe Coding**, utilizando inteligência artificial como ferramenta de apoio no desenvolvimento.

A IA auxilia na criação de códigos, resolução de problemas, melhorias de interface e implementação de funcionalidades, enquanto o projeto evolui de forma incremental.

O desenvolvimento também envolve estudar as soluções implementadas, compreender sua lógica e aprimorar gradualmente a estrutura da aplicação.

## ⚙️ Como executar o projeto

### Pré-requisitos

- XAMPP instalado.
- PHP 8.0 ou superior.
- MySQL.
- Git.

### Instalação

1. Clone o repositório:

   ```bash
   git clone https://github.com/arthurhenriquemelo2005/MoneyFlow.git
   ```

2. Coloque a pasta do projeto em `C:\xampp\htdocs\`.

3. Crie o banco de dados `moneyflow` no phpMyAdmin.

4. Importe a estrutura das tabelas do banco de dados.

5. Na pasta do projeto, copie o arquivo `.env.example` e renomeie a cópia para `.env`.

   No Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

6. Abra o arquivo `.env` e configure os dados de acesso ao seu MySQL:

   ```env
   DB_HOST=localhost
   DB_NAME=moneyflow
   DB_USER=root
   DB_PASSWORD=root
   ```

   Ajuste `DB_USER` e `DB_PASSWORD` conforme a configuração do seu MySQL. Se o usuário `root` não tiver senha, deixe `DB_PASSWORD=`.

7. Inicie o Apache e o MySQL pelo XAMPP.

8. Acesse:

   ```text
   http://localhost/MoneyFlow/
   ```

## 📌 Status do desenvolvimento

🚧 **Em desenvolvimento!**

<<<<<<< HEAD
O MoneyFlow continua recebendo novas funcionalidades, melhorias visuais e aprimoramentos de segurança.

O objetivo é evoluir gradualmente o sistema, aprimorando tanto sua estrutura quanto a experiência de utilização.
=======
O MoneyFlow continua recebendo novas funcionalidades, melhorias visuais e aprimoramentos de segurança. O objetivo é evoluir gradualmente o sistema, aprimorando tanto sua estrutura quanto a experiência de utilização.
>>>>>>> 158e2bb (seguranca: remover usuario de teste e adicionar configuracao de ambiente)

## 👨‍💻 Autor

**Arthur Henrique**

GitHub: [@arthurhenriquemelo2005](https://github.com/arthurhenriquemelo2005)

---

<p align="center">
  Desenvolvido com 💚, criatividade e Vibe Coding.
</p>

<p align="center">
  <strong>MoneyFlow — Organize suas finanças, acompanhe sua evolução.</strong>
</p>
