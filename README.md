<h1 align="center">Finanças Pessoais</h1>

<p align="center">
  <strong>Plataforma web para controle de finanças pessoais e acompanhamento de investimentos em criptomoedas e renda fixa.</strong>
</p>

<p align="center">
  O usuário registra receitas, despesas e operações de compra e venda. O sistema calcula o preço médio e o lucro ou prejuízo com cotações em tempo real, estima o rendimento da renda fixa pelo CDI, analisa o comportamento dos preços e avisa por e-mail quando um alerta é atingido.
</p>

<p align="center">
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="PHP 8.3" src="https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white">
  <img alt="Livewire 4" src="https://img.shields.io/badge/Livewire-4-FB70A9?logo=livewire&logoColor=white">
  <img alt="Tailwind CSS 4" src="https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?logo=tailwindcss&logoColor=white">
  <img alt="Vite 8" src="https://img.shields.io/badge/Vite-8-646CFF?logo=vite&logoColor=white">
  <img alt="PostgreSQL 16" src="https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white">
  <img alt="Docker Compose" src="https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white">
</p>

---

## Sumário

- [Visão geral](#visão-geral)
- [Funcionalidades](#funcionalidades)
- [Screenshots](#screenshots)
- [Arquitetura e tecnologias](#arquitetura-e-tecnologias)
- [Como executar](#como-executar)
- [Como testar](#como-testar)
- [Estrutura do projeto](#estrutura-do-projeto)
- [Regras de negócio](#regras-de-negócio)
- [Integrações externas](#integrações-externas)
- [Modelo de dados](#modelo-de-dados)
- [Autor](#autor)

## Visão geral

| Perfil | Quem é | O que faz |
|---|---|---|
| Usuário | Pessoa que controla as próprias finanças | Registra movimentações e investimentos, acompanha a carteira, configura alertas e recebe o resumo diário |
| Administrador | Responsável pelo sistema | Tem tudo do usuário, além da listagem de usuários e do cadastro de criptomoedas |

Cada usuário vê apenas os próprios dados. Todas as consultas são filtradas pelo usuário autenticado, e o acesso a registros de outros usuários retorna `403`.

## Funcionalidades

### Controle financeiro
- Categorias de receita e despesa
- Movimentações com valor, descrição, categoria e data
- Dashboard com receitas, despesas e saldo do mês, saldo disponível total e últimas movimentações

### Criptomoedas
- Carteiras para agrupar os ativos (ex.: Binance, Ledger)
- Operações de compra e venda com quantidade, preço unitário, taxas e data
- **Sugestão do preço atual** ao registrar uma operação
- **Posição calculada automaticamente** a partir das operações: quantidade, preço médio, valor investido, valor atual e resultado em aberto
- **Lucro realizado** em cada venda, no mês e no total
- Visualização em **BRL ou USD**
- **Análise de preço** com médias móveis, IFR (RSI), volatilidade e tendência

### Renda fixa
- Aplicações prefixadas (% ao ano) ou pós-fixadas (% do CDI)
- Valor atual estimado com o CDI diário do Banco Central e rendimento até hoje (R$ e %)
- **Projeção do valor no vencimento**
- Totais por aplicação no dashboard, junto com o CDI e a meta Selic atuais

### Alertas e notificações
- Alertas de preço "acima de" ou "abaixo de" um valor-alvo
- Verificação automática a cada 10 minutos, com envio de **e-mail** e registro no dashboard
- **Resumo financeiro diário** por e-mail às 8h, que pode ser desativado no perfil

### Geral
- Autenticação com Laravel Fortify: cadastro, login, 2FA e passkeys
- Listagem de usuários e cadastro de criptomoedas restritos a administradores
- Confirmações de exclusão e mensagens de sucesso com SweetAlert2
- Tema claro e escuro

## Screenshots

As imagens ficam em [`docs/screenshots`](docs/screenshots) e foram geradas com Playwright a partir dos [dados de demonstração](#dados-de-demonstração).

### Acesso

| Página inicial | Login |
|---|---|
| ![Página inicial](docs/screenshots/01-inicio.png) | ![Login](docs/screenshots/02-login.png) |

### Dashboard e investimentos

| Dashboard | Meus investimentos |
|---|---|
| ![Dashboard](docs/screenshots/03-dashboard.png) | ![Meus investimentos](docs/screenshots/04-meus-investimentos.png) |

| Meus investimentos em USD | Análise de preço |
|---|---|
| ![Meus investimentos em USD](docs/screenshots/05-meus-investimentos-usd.png) | ![Análise de preço](docs/screenshots/08-analise-de-preco.png) |

### Operações

| Operações com lucro realizado | Nova operação com preço atual |
|---|---|
| ![Operações](docs/screenshots/06-operacoes.png) | ![Nova operação](docs/screenshots/07-nova-operacao-preco-atual.png) |

### Renda fixa, movimentações e alertas

| Renda fixa | Movimentações |
|---|---|
| ![Renda fixa](docs/screenshots/09-renda-fixa.png) | ![Movimentações](docs/screenshots/10-movimentacoes.png) |

| Alertas | Confirmação de exclusão |
|---|---|
| ![Alertas](docs/screenshots/11-alertas.png) | ![Confirmação de exclusão](docs/screenshots/12-confirmacao-exclusao.png) |

### E-mails

| E-mail de alerta | E-mail de resumo diário |
|---|---|
| ![E-mail de alerta](docs/screenshots/14-email-alerta.png) | ![E-mail de resumo diário](docs/screenshots/15-email-resumo-diario.png) |

## Arquitetura e tecnologias

```
┌───────────────────────────┐        ┌───────────────────────────┐        ┌──────────────┐
│  Navegador                │  HTTP  │  Laravel 13 (app)         │        │  PostgreSQL  │
│  Blade + Livewire + Flux  │ ─────▶ │  Controllers · Services   │ ─────▶ │      16      │
│  Alpine · SweetAlert2     │ ◀───── │  Notifications · Mail     │        │    :5432     │
└───────────────────────────┘  :8000 └────────────┬──────────────┘        └──────────────┘
                                                  │
                     ┌────────────────────────────┼─────────────────────────────┐
                     ▼                            ▼                             ▼
          ┌────────────────────┐      ┌───────────────────────┐      ┌────────────────────┐
          │  CoinGecko API     │      │  Banco Central (SGS)  │      │  Mailpit / SMTP    │
          │  cotações e        │      │  CDI e Selic          │      │  e-mails de alerta │
          │  histórico em BRL  │      │                       │      │  e resumo diário   │
          └────────────────────┘      └───────────────────────┘      └────────────────────┘
                     ▲
          ┌──────────┴─────────┐
          │  scheduler         │  alertas:verificar (10 min) · resumo:enviar-diario (8h)
          └────────────────────┘
```

| Camada | Tecnologias |
|---|---|
| Interface | Blade, Livewire 4, Flux UI 2, Alpine.js, Tailwind CSS 4, SweetAlert2, Vite 8 |
| Backend | Laravel 13, PHP 8.3, Eloquent ORM, Laravel Fortify, Laravel Scheduler, Notifications |
| Banco de dados | PostgreSQL 16 |
| Integrações | CoinGecko API, API SGS do Banco Central |
| Infraestrutura | Docker Compose: app, scheduler, postgres, vite e mailpit |
| Qualidade | PHPUnit, PHPStan (Larastan), Laravel Pint |

## Como executar

### Pré-requisitos
- Docker e Docker Compose v2
- Git
- Uma chave gratuita da API do CoinGecko (plano Demo), criada em [coingecko.com/en/developers/dashboard](https://www.coingecko.com/en/developers/dashboard). O sistema também funciona sem chave, mas com limite bem menor de requisições.

### 1. Clonar o repositório

```bash
git clone https://github.com/JoaohCalza/personal-finance-platform.git
cd personal-finance-platform
```

### 2. Configurar o ambiente

```bash
cp .env.example .env
```

O `.env.example` já aponta para os containers do Postgres e do Mailpit. Preencha só a chave do CoinGecko:

```env
COINGECKO_API_KEY=CG-sua-chave
```

### 3. Instalar as dependências e gerar a chave da aplicação

```bash
docker compose build app
docker compose run --rm --no-deps app sh -c "composer install && php artisan key:generate"
```

O `compose.yml` monta o projeto dentro dos containers. Por isso a pasta `vendor` precisa existir localmente. As dependências de JavaScript são instaladas pelo container `vite` ao subir.

### 4. Subir os containers e criar o banco

```bash
docker compose up -d
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed --class=DemoSeeder
```

| Serviço | URL |
|---|---|
| Aplicação | http://localhost:8000 |
| Mailpit (e-mails enviados) | http://localhost:8025 |
| Vite (dev server) | http://localhost:5174 |
| PostgreSQL | localhost:5432 (usuário `postgres` / senha `postgres`) |

### Comandos úteis

```bash
docker compose logs -f scheduler                          # execução das tarefas agendadas
docker compose exec app php artisan alertas:verificar     # verifica os alertas agora
docker compose exec app php artisan resumo:enviar-diario  # envia o resumo diário agora
docker compose exec app php artisan schedule:list         # tarefas agendadas
docker compose exec app php artisan test --compact        # testes
docker compose exec app vendor/bin/phpstan analyse        # análise estática
docker compose down                                       # parar os containers
docker compose down -v                                    # parar e apagar o banco
```

## Como testar

### Dados de demonstração

O `DemoSeeder` cria duas contas e um conjunto de dados fictícios. Pode ser executado de novo para restaurar os dados.

| Conta | E-mail | Senha |
|---|---|---|
| Usuário | `demo@financas.local` | `Demo@1234` |
| Administrador | `admin@financas.local` | `Admin@1234` |

O usuário demo já tem duas carteiras com operações em BTC, ETH e SOL (incluindo uma venda com lucro), duas aplicações de renda fixa, movimentações dos dois últimos meses e dois alertas de preço.

### Roteiro sugerido

1. **Dashboard.** Entre com `demo@financas.local` e confira o saldo do mês, o patrimônio investido, as posições em cripto com a cotação atual, o lucro realizado e a renda fixa com o CDI e a Selic.
2. **BRL e USD.** No quadro de criptomoedas, alterne entre **BRL** e **USD**.
3. **Registrar uma compra.** Em **Operações → Nova operação**, escolha uma criptomoeda: o preço unitário é preenchido com a cotação atual. Salve e veja a posição e o preço médio atualizados em **Meus investimentos**.
4. **Registrar uma venda.** Venda parte da posição e veja o **resultado da venda** na lista de operações. Uma venda maior que a quantidade disponível é recusada.
5. **Análise de preço.** Em **Criptomoedas**, abra o Bitcoin e veja a tendência, o IFR, as médias móveis e a volatilidade.
6. **Renda fixa.** Cadastre um CDB a 110% do CDI com data de aplicação no passado e veja o valor atual estimado.
7. **Alerta.** Crie um alerta "acima de" com valor menor que a cotação atual e rode:
   ```bash
   docker compose exec app php artisan alertas:verificar
   ```
   O e-mail aparece no **Mailpit** (http://localhost:8025) e o aviso aparece em "Alertas disparados" no dashboard. Sem rodar o comando, o scheduler faz isso sozinho em até 10 minutos.
8. **Resumo diário.** Rode `docker compose exec app php artisan resumo:enviar-diario` e abra o e-mail no Mailpit. A opção de receber ou não fica em **Configurações › Perfil**.
9. **Confirmações.** Tente excluir uma carteira: o SweetAlert avisa que as operações dela também serão excluídas.
10. **Administração.** Entre com `admin@financas.local`: o menu passa a mostrar **Usuários**, e a tela de **Criptomoedas** permite cadastrar novas moedas.
11. **Isolamento entre usuários.** Crie outra conta em **Criar conta** e confirme que nenhum dado do usuário demo aparece.

### Testes automatizados

```bash
docker compose exec app php artisan test --compact
```

Os testes usam SQLite em memória e não tocam o banco de desenvolvimento. Todas as chamadas às APIs externas são simuladas com `Http::fake()`, e requisições não simuladas são bloqueadas (`Http::preventStrayRequests()`).

## Estrutura do projeto

```
personal-finance-platform/
├── app/
│   ├── Console/Commands/        # alertas:verificar e resumo:enviar-diario
│   ├── Http/Controllers/        # Dashboard, investimentos e CRUDs
│   ├── Models/                  # User, Categoria, Movimentacao, Carteira, Criptomoeda,
│   │                            # OperacaoCripto, AtivoCarteira, InvestimentoRendaFixa, Alerta
│   ├── Notifications/           # AlertaPrecoAtingido e ResumoDiario
│   └── Services/                # Regras de negócio e integrações
│       ├── PosicaoCriptoService.php     # preço médio, posições e lucro realizado
│       ├── ResumoFinanceiroService.php  # números do dashboard e do resumo diário
│       ├── AnalisePrecoService.php      # algoritmo de análise de preços
│       ├── RendaFixaService.php         # valor atual estimado da renda fixa
│       ├── CoinGeckoService.php         # cotações e histórico
│       └── BancoCentralService.php      # CDI e Selic
├── database/
│   ├── migrations/
│   └── seeders/                 # CriptomoedaSeeder e DemoSeeder
├── resources/
│   ├── js/app.js                # SweetAlert2 (confirmações e toasts)
│   └── views/                   # Telas Blade, componentes e e-mails
├── routes/
│   ├── web.php                  # Rotas da aplicação
│   └── console.php              # Agendamento das tarefas
├── tests/                       # Testes de feature e unitários
├── docs/screenshots/            # Capturas usadas neste README
├── compose.yml                  # app, scheduler, postgres, vite e mailpit
└── Dockerfile
```

## Regras de negócio

### Posição e preço médio

A posição de cada criptomoeda em cada carteira é **calculada a partir das operações**, em ordem cronológica, e não pode ser editada manualmente. Para registrar algo comprado antes de usar o sistema, basta cadastrar a compra com a data e o preço originais.

```
compra:  custo total += quantidade × preço unitário + taxas
         quantidade  += quantidade comprada
venda:   custo total −= quantidade vendida × preço médio
         quantidade  −= quantidade vendida

preço médio = custo total ÷ quantidade
```

Uma venda maior que a quantidade disponível na carteira é recusada.

### Resultado

```
resultado em aberto = quantidade × cotação atual − quantidade × preço médio
lucro realizado     = (quantidade vendida × preço de venda − taxas) − quantidade vendida × preço médio na data da venda
```

Em USD, a cotação vem direto da API, e os valores registrados em reais são convertidos pela taxa implícita na cotação de cada moeda (preço em BRL ÷ preço em USD).

### Renda fixa

| Rentabilidade | Cálculo do valor atual estimado (bruto) |
|---|---|
| Prefixado (% a.a.) | `valor aplicado × (1 + taxa)^(dias corridos ÷ 365)` |
| Pós-fixado (% do CDI) | `valor aplicado × Π (1 + CDI do dia × percentual contratado)` |

O cálculo para no vencimento da aplicação. Os valores são brutos, sem imposto de renda.

**Projeção no vencimento:** parte do valor atual e aplica a taxa até a data de vencimento. Nos pós-fixados, supõe que o CDI anual de hoje se mantenha, com 252 dias úteis por ano:

```
CDI diário = (1 + CDI anual)^(1/252) − 1
projeção   = valor atual × (1 + CDI diário × percentual contratado)^(dias úteis restantes)
```

### Análise de preço

Calculada sobre os preços diários dos últimos 90 dias. Precisa de pelo menos 31 dias de histórico.

| Indicador | Regra |
|---|---|
| Tendência | **alta** se preço > MM7 > MM30 · **baixa** se preço < MM7 < MM30 · **lateral** nos demais casos |
| IFR (14 dias) | **sobrecomprado** se ≥ 70 · **sobrevendido** se ≤ 30 · **neutro** entre os dois |
| Volatilidade | desvio padrão dos retornos diários dos últimos 30 dias |
| Variação | percentual em 7 e 30 dias |

### Alertas

| Tipo | Dispara quando |
|---|---|
| `acima` | cotação ≥ valor-alvo |
| `abaixo` | cotação ≤ valor-alvo |

Ao disparar, o alerta envia um e-mail, fica registrado no dashboard e é **desativado** para não repetir. Pode ser reativado na edição.

### Agendamento

| Tarefa | Frequência |
|---|---|
| `alertas:verificar` | a cada 10 minutos |
| `resumo:enviar-diario` | todos os dias às 8h (America/Sao_Paulo), com as movimentações do dia anterior |

## Integrações externas

| API | Uso | Cache |
|---|---|---|
| [CoinGecko](https://docs.coingecko.com) `/simple/price` | Cotação em BRL e USD e variação de 24h | 5 minutos |
| [CoinGecko](https://docs.coingecko.com) `/coins/{id}/market_chart` | Histórico diário de 90 dias para a análise | 1 hora |
| [Banco Central – SGS](https://dadosabertos.bcb.gov.br) série 12 | CDI diário | 6 horas |
| Banco Central – SGS séries 4389 e 432 | CDI anualizado e meta Selic | 6 horas |

Se uma API estiver indisponível, as telas continuam funcionando e mostram "Indisponível" no lugar do valor.

## Modelo de dados

```
users ──< categorias ──< movimentacoes >── users
users ──< carteiras ──< operacoes_cripto >── criptomoedas
                    └──< ativos_carteira  >── criptomoedas   (posição calculada)
users ──< investimentos_renda_fixa
users ──< alertas >── criptomoedas
users ──< notifications                                     (alertas disparados)
```

| Tabela | Principais campos |
|---|---|
| `users` | nome, e-mail, senha, `is_admin`, `receber_resumo_diario` |
| `categorias` | nome, tipo (`receita` ou `despesa`) |
| `movimentacoes` | categoria, tipo, valor, descrição, data |
| `carteiras` | nome |
| `criptomoedas` | nome, símbolo, `api_id` (id no CoinGecko) |
| `operacoes_cripto` | carteira, criptomoeda, tipo (`compra` ou `venda`), quantidade, preço unitário, taxas, data |
| `ativos_carteira` | carteira, criptomoeda, quantidade, preço médio |
| `investimentos_renda_fixa` | tipo, indexador (`prefixado` ou `cdi`), valor aplicado, taxa, aplicação, vencimento |
| `alertas` | criptomoeda, tipo (`acima` ou `abaixo`), valor-alvo, ativo, `disparado_em` |

## Autor

<table>
  <tr>
    <td align="center">
      <a href="https://github.com/JoaohCalza">
        <img src="https://github.com/JoaohCalza.png" width="100" alt="João Henrique Calza"><br>
        <sub>João Henrique Calza</sub>
      </a>
    </td>
  </tr>
</table>
