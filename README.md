# Nuvende App - Teste Técnico

Uma aplicação web desenvolvida em Laravel para gerenciamento de cobranças e pagamentos, integrada com a API da Nuvende.

## 📋 Descrição

Este projeto é uma aplicação web que permite aos usuários:
- Fazer login e registro de usuários
- Visualizar um dashboard com informações de cobranças
- Criar e gerenciar cobranças
- Visualizar status de cobranças
- Gerar códigos QR para pagamentos
- Integração com a API da Nuvende para processamento de pagamentos

## 📸 Screenshots

### Tela de Login
![Tela de Login](assets/login.png)

### Dashboard - Visualização de Cobranças
![Dashboard - Lista de Cobranças](assets/get.png)

### Criação de Nova Cobrança
![Criar Cobrança](assets/create.png)

## 🚀 Tecnologias Utilizadas

- **Backend**: Laravel 12.x (PHP 8.2+)
- **Frontend**: Tailwind CSS 4.x, Vite
- **Banco de Dados**: MySQL 8.0
- **Cache/Sessões**: Redis
- **Containerização**: Docker & Docker Compose
- **QR Code**: Endroid QR Code
- **Testes**: PHPUnit

## 📦 Estrutura do Projeto

```
nuvende-app/
├── app/
│   ├── Http/Controllers/     # Controladores da aplicação
│   ├── Models/              # Modelos Eloquent
│   └── ...
├── config/                  # Configurações do Laravel
├── database/               # Migrations, Seeders, Factories
├── docker/                 # Configurações Docker
├── public/                 # Arquivos públicos
├── resources/              # Views, CSS, JS
├── routes/                 # Definição de rotas
├── storage/                # Logs, cache, sessões
├── tests/                  # Testes automatizados
└── vendor/                 # Dependências Composer
```

## 🛠️ Instalação e Configuração

### Pré-requisitos

- Docker e Docker Compose
- PHP 8.2+ (para desenvolvimento local)
- Composer
- Node.js e npm

### Instalação com Docker (Recomendado)

1. **Clone o repositório**
   ```bash
   git clone <url-do-repositorio>
   cd nuvende-app
   ```

2. **Configure as variáveis de ambiente**
   ```bash
   cp .env.example .env
   # Edite o arquivo .env com suas configurações
   ```

3. **Inicie os containers**
   ```bash
   docker-compose up -d
   ```

4. **Instale as dependências e configure a aplicação**
   ```bash
   docker-compose exec app composer install
   docker-compose exec app php artisan key:generate
   docker-compose exec app php artisan migrate
   docker-compose exec app npm install
   docker-compose exec app npm run build
   ```

5. **Acesse a aplicação**
   - Aplicação: http://localhost:8000
   - phpMyAdmin: http://localhost:8080

### Instalação Local (Desenvolvimento)

1. **Instale as dependências PHP**
   ```bash
   composer install
   ```

2. **Configure o banco de dados**
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan migrate
   ```

3. **Instale as dependências Node.js**
   ```bash
   npm install
   npm run dev
   ```

4. **Execute a aplicação**
   ```bash
   php artisan serve
   ```

## 🔧 Scripts Disponíveis

### Composer Scripts
```bash
composer setup
composer dev
composer test
```

### NPM Scripts
```bash
npm run dev
npm run build
```

## 🌐 Rotas Principais

### Rotas Públicas
- `GET /` - Redireciona para login
- `GET /login` - Formulário de login
- `POST /login` - Processa login
- `GET /register` - Formulário de registro
- `POST /register` - Processa registro

### Rotas Protegidas (Autenticadas)
- `GET /dashboard` - Dashboard principal
- `GET /cobrancas` - Lista de cobranças
- `POST /cobrancas` - Criar nova cobrança
- `GET /cobrancas/{id}` - Visualizar cobrança
- `GET /cobrancas/{id}/status` - Status da cobrança
- `GET /cobrancas/{id}/qr-code` - QR Code da cobrança

## 🔐 Configuração da API Nuvende

A aplicação está configurada para se integrar com a API da Nuvende. As seguintes variáveis de ambiente devem ser configuradas:

```env
NUVENDE_ENV=homologacao
NUVENDE_BASE_URL=https://api-h.nuvende.com.br
NUVENDE_CLIENT_ID=de846a35-d51d-42c6-9ffe-b5a71a0685dd
NUVENDE_CLIENT_SECRET=teste2025
NUVENDE_PIX_KEY=59ba4ca7-e1d4-433f-8dbf-77e692434a69
NUVENDE_ACCOUNT_ID=d9c4e578-fd05-4de0-8543-fb32235114a5
```

## 🧪 Testes

Execute os testes com:
```bash
composer test
# ou
php artisan test
```

## 🐳 Docker Services

A aplicação utiliza os seguintes serviços Docker:

- **app**: Aplicação Laravel (PHP 8.2 + Apache)
- **mysql**: Banco de dados MySQL 8.0
- **redis**: Cache e sessões Redis
- **phpmyadmin**: Interface web para MySQL

## 📊 Funcionalidades Implementadas

- ✅ Sistema de autenticação (login/registro)
- ✅ Dashboard com estatísticas
- ✅ CRUD de cobranças
- ✅ Geração de QR Codes
- ✅ Consulta de status de cobranças
- ✅ Integração com API Nuvende
- ✅ Interface responsiva com Tailwind CSS
- ✅ Containerização com Docker
- ✅ Testes automatizados

## 🔍 Estrutura de Dados

### Principais Tabelas
- **users**: Usuários do sistema
- **cobrancas**: Cobranças criadas
- **pix_transactions**: Transações PIX

## 🚀 Deploy

Para deploy em produção:

1. Configure as variáveis de ambiente para produção
2. Execute `composer install --optimize-autoloader --no-dev`
3. Execute `npm run build`
4. Configure seu servidor web para apontar para a pasta `public/`

## 📝 Notas de Desenvolvimento

- A aplicação utiliza Redis para cache e sessões
- QR Codes são gerados usando a biblioteca Endroid QR Code
- A integração com a API Nuvende está configurada para ambiente de homologação
- O sistema de autenticação utiliza as funcionalidades nativas do Laravel

## 🤝 Contribuição

Este é um projeto de teste técnico. Para contribuir:

1. Faça um fork do projeto
2. Crie uma branch para sua feature
3. Commit suas mudanças
4. Push para a branch
5. Abra um Pull Request

## 📄 Licença

Este projeto está sob a licença MIT. Veja o arquivo [LICENSE](LICENSE) para mais detalhes.

---

**Desenvolvido por**: [Seu Nome]  
**Data**: 2025  
**Versão**: 1.0.0
