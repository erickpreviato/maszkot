Instruções Rápidas de Inicialização

Abra o terminal no diretório do projeto e suba os contêineres Docker:
docker-compose up -d --build

Execute as Migrações de Banco de Dados:
docker-compose exec web php spark migrate

Execute o Seeder para povoar a base com todos os dados fictícios:
docker-compose exec web php spark db:seed DatabaseSeeder

Pronto! Acesse os Portais pelo Navegador:

Portal Gateway Principal: http://localhost/

Acesso do Tutor (Cliente): http://localhost/meu-pet/login
E-mail: tutor@exemplo.com | Senha: 123456

Acesso Profissional (Estabelecimento): http://localhost/business/login
E-mail: dono@petmaszkot.com.br | Senha: 123456

Acesso Administrativo SaaS (Super Admin): http://localhost/super-admin/login
E-mail: admin@maszkot.com.br | Senha: 123456