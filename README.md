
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
- [x] Planejamento financeiro mensal por categoria.
- [x] Acompanhamento de limites de gastos.
- [x] Alertas de limites próximos ou ultrapassados.
- [x] Melhorias na experiência do usuário (UX/UI).
- [ ] Novas funcionalidades financeiras.
- [ ] Otimizações de desempenho e segurança.

## 🗄️ Banco de dados

O MoneyFlow utiliza o **MySQL** como sistema de gerenciamento de banco de dados. O banco possui o nome `moneyflow` e é organizado em quatro tabelas principais.

### Estrutura das tabelas

#### 1. users

Responsável por armazenar os dados dos usuários cadastrados no sistema.

| Campo | Tipo | Descrição |
|---|---|---|
| id | INT | Identificador do usuário (PK). |
| name | VARCHAR(100) | Nome do usuário. |
| email | VARCHAR(150) | E-mail de acesso (único). |
| password | VARCHAR(255) | Senha criptografada. |
| created_at | TIMESTAMP | Data de criação da conta. |

#### 2. categories

Armazena as categorias utilizadas para classificar receitas e despesas.

| Campo | Tipo | Descrição |
|---|---|---|
| id | INT | Identificador da categoria (PK). |
| user_id | INT | Usuário proprietário da categoria (FK, aceita NULL). |
| name | VARCHAR(100) | Nome da categoria. |
| type | ENUM | Tipo: income ou expense. |
| color | VARCHAR(20) | Cor utilizada na interface. |
| icon | VARCHAR(50) | Ícone Lucide da categoria. |
| created_at | TIMESTAMP | Data de criação. |

Categorias com `user_id` nulo podem representar categorias padrão compartilhadas pelo sistema.

#### 3. transactions

Responsável por armazenar as movimentações financeiras dos usuários.

| Campo | Tipo | Descrição |
|---|---|---|
| id | INT | Identificador da transação (PK). |
| user_id | INT | Usuário responsável pela transação (FK). |
| category_id | INT | Categoria associada (FK, aceita NULL). |
| description | VARCHAR(150) | Descrição da movimentação. |
| amount | DECIMAL(10,2) | Valor da movimentação. |
| type | ENUM | Tipo: income ou expense. |
| transaction_date | DATE | Data da movimentação. |
| notes | TEXT | Observações adicionais. |
| created_at | TIMESTAMP | Data de criação do registro. |

#### 4. budgets

Responsável por armazenar os limites de gastos definidos pelos usuários para cada categoria e mês.

| Campo | Tipo | Descrição |
|---|---|---|
| id | INT | Identificador do planejamento (PK). |
| user_id | INT | Usuário responsável pelo planejamento (FK). |
| category_id | INT | Categoria relacionada ao limite (FK). |
| reference_month | DATE | Mês de referência do planejamento. |
| limit_amount | DECIMAL(10,2) | Valor máximo planejado para gastar. |
| created_at | TIMESTAMP | Data de criação. |
| updated_at | TIMESTAMP | Data da última atualização. |

A tabela permite que o usuário estabeleça limites mensais por categoria, acompanhe os valores utilizados e visualize alertas quando estiver próximo de ultrapassar o orçamento.

### Relacionamentos

- Um usuário pode possuir várias categorias.
- Um usuário pode registrar várias transações.
- Um usuário pode criar vários planejamentos financeiros.
- Uma categoria pode estar associada a várias transações.
- Uma categoria pode possuir vários planejamentos, referentes a meses diferentes.
- Cada planejamento está vinculado a um usuário, uma categoria e um mês específico.
- O sistema impede a criação de dois planejamentos para a mesma categoria, usuário e mês.

### Diagrama de relacionamento

```mermaid
erDiagram
    USERS ||--o{ CATEGORIES : possui
    USERS ||--o{ TRANSACTIONS : registra
    USERS ||--o{ BUDGETS : define
    CATEGORIES ||--o{ TRANSACTIONS : classifica
    CATEGORIES ||--o{ BUDGETS : possui

    USERS {
        int id PK
        varchar name
        varchar email
        varchar password
        timestamp created_at
    }

    CATEGORIES {
        int id PK
        int user_id FK
        varchar name
        enum type
        varchar color
        varchar icon
        timestamp created_at
    }

    TRANSACTIONS {
        int id PK
        int user_id FK
        int category_id FK
        varchar description
        decimal amount
        enum type
        date transaction_date
        text notes
        timestamp created_at
    }

    BUDGETS {
        int id PK
        int user_id FK
        int category_id FK
        date reference_month
        decimal limit_amount
        timestamp created_at
        timestamp updated_at
    }
```

### SQL — criação do banco de dados

Abaixo está o script SQL para criação do banco e das tabelas:

```sql
CREATE DATABASE IF NOT EXISTS moneyflow
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE moneyflow;

-- Tabela de usuários
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de categorias
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    color VARCHAR(20) NOT NULL DEFAULT '#35E08B',
    icon VARCHAR(50) NOT NULL DEFAULT 'circle',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_categories_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de transações
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NULL,
    description VARCHAR(150) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    transaction_date DATE NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_transactions_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_transactions_category
        FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de planejamento financeiro
CREATE TABLE budgets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    reference_month DATE NOT NULL,
    limit_amount DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_budgets_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_budgets_category
        FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE CASCADE,

    CONSTRAINT unique_user_category_month
        UNIQUE (user_id, category_id, reference_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

> **Importante:** o script representa a estrutura documentada do banco. Se você já possui o banco criado e com dados, não execute novamente os comandos de criação das tabelas. Confira os campos existentes antes de qualquer alteração.

## 🛠️ Tecnologias utilizadas

| Tecnologia | Utilização |
|---|---|
| PHP | Back-end e regras de negócio |
| MySQL | Banco de dados |
| Tailwind CSS | Estilização da interface |
| JavaScript | Interatividade |
| Lucide Icons | Ícones |
| Chart.js | Gráficos e visualização de dados |

## 🤖 Desenvolvimento com Vibe Coding

O projeto está sendo construído com a metodologia **Vibe Coding**, utilizando inteligência artificial como ferramenta de apoio no desenvolvimento.

A IA auxilia na criação de códigos, resolução de problemas, melhorias de interface e implementação de funcionalidades, enquanto o projeto evolui de forma incremental.

## ⚙️ Como executar o projeto

### Pré-requisitos

- XAMPP instalado.
- PHP.
- MySQL.
- Git.

### Instalação

1. Clone o repositório:

   ```bash
   git clone https://github.com/arthurhenriquemelo2005/MoneyFlow.git
   ```

2. Coloque a pasta do projeto em `C:\xampp\htdocs\`.

3. Crie o banco de dados `moneyflow` no phpMyAdmin.

4. Execute o script SQL disponibilizado na seção Banco de Dados.

5. Configure a conexão com o banco de dados no arquivo `database.php`.

6. Inicie o Apache e o MySQL pelo XAMPP.

7. Acesse:

   ```text
   http://localhost/MoneyFlow/
   ```

## 📌 Status do desenvolvimento

🚧 **Em desenvolvimento!**

O MoneyFlow continua recebendo novas funcionalidades, melhorias visuais e otimizações. O objetivo é evoluir gradualmente o sistema, aprimorando tanto sua estrutura quanto a experiência de utilização.

## 👨‍💻 Autor

**Arthur Henrique**

GitHub: [@arthurhenriquemelo2005](https://github.com/arthurhenriquemelo2005)

---

<p align="center">
  <strong>MoneyFlow — Organize suas finanças, acompanhe sua evolução.</strong>
</p>
