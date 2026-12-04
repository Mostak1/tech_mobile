<?php

namespace App\Console\Commands;

use App\Services\TenantProvisioningService;
use Illuminate\Console\Command;

class TenantCreateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:create
                            {--name= : Name of the tenant shop/business}
                            {--subdomain= : Subdomain or full domain (e.g. shop2 or shop2.techseba.com)}
                            {--db-host=127.0.0.1 : Database host}
                            {--db-port=3306 : Database port}
                            {--db-name= : Database name for the tenant}
                            {--db-user= : Database username}
                            {--db-pass= : Database password}
                            {--email=admin@example.com : Initial Admin email}
                            {--password=password123 : Initial Admin password}
                            {--cpanel : Skip CREATE DATABASE and connect to an existing blank cPanel DB}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Provision a new isolated POS tenant database, run migrations, seed initial data, and create admin user';

    /**
     * Execute the console command.
     */
    public function handle(TenantProvisioningService $provisioningService)
    {
        $name = $this->option('name') ?: $this->ask('Enter Tenant Business Name');
        $domainOrSubdomain = $this->option('subdomain') ?: $this->ask('Enter Subdomain or Full Domain (e.g. shop2.techseba.com)');
        $dbHost = $this->option('db-host') ?: '127.0.0.1';
        $dbPort = $this->option('db-port') ?: '3306';
        $dbName = $this->option('db-name') ?: $this->ask('Enter Database Name');
        $dbUser = $this->option('db-user') ?: config('database.connections.mysql.username', 'root');
        $dbPass = $this->option('db-pass') !== null ? (string) $this->option('db-pass') : (string) config('database.connections.mysql.password', '');
        $email = $this->option('email');
        $password = $this->option('password');
        $cpanelMode = (bool) $this->option('cpanel');

        try {
            $result = $provisioningService->provision([
                'name' => $name,
                'domain_or_subdomain' => $domainOrSubdomain,
                'database_host' => $dbHost,
                'database_port' => $dbPort,
                'database_name' => $dbName,
                'database_username' => $dbUser,
                'database_password' => $dbPass,
                'admin_email' => $email,
                'admin_password' => $password,
                'create_db_if_missing' => ! $cpanelMode,
            ]);

            $this->info('Tenant successfully provisioned!');
            $this->info('URL: ' . $result['login_url']);
            $this->info('Database: ' . $result['tenant']->database_name);
            $this->info('Admin Email: ' . $email);

            return 0;
        } catch (\Throwable $e) {
            $this->error('Provisioning failed: ' . $e->getMessage());

            return 1;
        }
    }
}
