#!/bin/bash

# Nuvende PIX - Setup Local (Sem Docker)
# Este script configura o ambiente de desenvolvimento local

set -e

echo "🚀 NUVENDE PIX - SETUP LOCAL"
echo "============================="
echo ""

# Cores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Função para imprimir mensagens coloridas
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Verificar se o PHP está instalado
check_php() {
    print_status "Verificando PHP..."
    if command -v php &> /dev/null; then
        PHP_VERSION=$(php -r "echo PHP_VERSION;")
        print_success "PHP $PHP_VERSION encontrado"

        # Verificar versão mínima
        if php -r "exit(version_compare(PHP_VERSION, '8.1.0', '<') ? 1 : 0);"; then
            print_success "Versão do PHP compatível (8.1+)"
        else
            print_error "PHP 8.1+ é necessário. Versão atual: $PHP_VERSION"
            exit 1
        fi
    else
        print_error "PHP não encontrado. Instale PHP 8.1+ primeiro."
        exit 1
    fi
}

# Verificar se o Composer está instalado
check_composer() {
    print_status "Verificando Composer..."
    if command -v composer &> /dev/null; then
        COMPOSER_VERSION=$(composer --version | cut -d' ' -f3)
        print_success "Composer $COMPOSER_VERSION encontrado"
    else
        print_error "Composer não encontrado. Instale o Composer primeiro."
        exit 1
    fi
}

# Verificar se o MySQL está disponível
check_mysql() {
    print_status "Verificando MySQL..."
    if command -v mysql &> /dev/null; then
        print_success "MySQL encontrado"
    else
        print_warning "MySQL não encontrado. Certifique-se de que está instalado e rodando."
    fi
}

# Instalar dependências PHP
install_dependencies() {
    print_status "Instalando dependências PHP..."
    composer install --no-dev --optimize-autoloader
    print_success "Dependências instaladas"
}

# Configurar arquivo .env
setup_env() {
    print_status "Configurando arquivo .env..."

    if [ ! -f .env ]; then
        if [ -f .env.example ]; then
            cp .env.example .env
            print_success "Arquivo .env criado a partir do .env.example"
        else
            print_error "Arquivo .env.example não encontrado"
            exit 1
        fi
    else
        print_warning "Arquivo .env já existe"
    fi

    # Gerar chave da aplicação
    print_status "Gerando chave da aplicação..."
    php artisan key:generate
    print_success "Chave da aplicação gerada"
}

# Configurar banco de dados
setup_database() {
    print_status "Configurando banco de dados..."

    # Verificar se as variáveis de banco estão configuradas
    if grep -q "DB_DATABASE=nuvende" .env; then
        print_success "Configuração de banco encontrada no .env"
    else
        print_warning "Configure as variáveis de banco no arquivo .env:"
        echo "DB_CONNECTION=mysql"
        echo "DB_HOST=127.0.0.1"
        echo "DB_PORT=3306"
        echo "DB_DATABASE=nuvende"
        echo "DB_USERNAME=seu_usuario"
        echo "DB_PASSWORD=sua_senha"
        echo ""
        read -p "Pressione Enter após configurar o banco de dados..."
    fi

    # Executar migrações
    print_status "Executando migrações..."
    php artisan migrate --seed
    print_success "Banco de dados configurado"
}

# Limpar cache
clear_cache() {
    print_status "Limpando cache..."
    php artisan cache:clear
    php artisan config:clear
    php artisan route:clear
    php artisan view:clear
    print_success "Cache limpo"
}

# Executar testes
run_tests() {
    print_status "Executando testes..."
    if php artisan test --testsuite=Unit; then
        print_success "Testes unitários executados com sucesso"
    else
        print_warning "Alguns testes falharam, mas o setup continuará"
    fi
}

# Mostrar informações finais
show_final_info() {
    echo ""
    echo "🎉 SETUP LOCAL CONCLUÍDO!"
    echo "========================="
    echo ""
    echo "📋 Próximos passos:"
    echo "1. Configure as credenciais da API Nuvende no arquivo .env"
    echo "2. Inicie o servidor: php artisan serve"
    echo "3. Acesse: http://localhost:8000"
    echo ""
    echo "🔑 Credenciais demo:"
    echo "   Email: demo@nuvende.com"
    echo "   Senha: demo123"
    echo ""
    echo "🧪 Comandos úteis:"
    echo "   php artisan serve          # Iniciar servidor"
    echo "   php artisan test           # Executar testes"
    echo "   php artisan nuvende:demo-completa  # Demonstração"
    echo "   php artisan migrate:fresh --seed   # Reset do banco"
    echo ""
    echo "📚 Documentação:"
    echo "   GUIA_EXECUCAO.md          # Guia completo"
    echo "   README.md                 # Documentação principal"
    echo ""
}

# Função principal
main() {
    echo "Iniciando setup local do Nuvende PIX..."
    echo ""

    check_php
    check_composer
    check_mysql
    install_dependencies
    setup_env
    setup_database
    clear_cache
    run_tests
    show_final_info
}

# Executar função principal
main "$@"
