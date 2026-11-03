<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261103114427 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Customers, orders, payments, refunds and idempotency keys.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE customers (id UUID NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, country CHAR(2) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_62534E21E7927C74 ON customers (email)');
        $this->addSql('CREATE TABLE idempotency_keys (idempotency_key VARCHAR(255) NOT NULL, request_hash CHAR(64) NOT NULL, response_status INT NOT NULL, response_body TEXT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (idempotency_key))');
        $this->addSql('CREATE TABLE orders (updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, product VARCHAR(120) NOT NULL, amount_minor INT NOT NULL, currency VARCHAR(3) NOT NULL, status VARCHAR(20) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, customer_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_orders_status_created_at ON orders (status, created_at)');
        $this->addSql('CREATE INDEX idx_orders_customer_id ON orders (customer_id)');
        $this->addSql('CREATE TABLE payments (id UUID NOT NULL, attempt INT NOT NULL, amount_minor INT NOT NULL, currency VARCHAR(3) NOT NULL, status VARCHAR(20) NOT NULL, provider VARCHAR(40) NOT NULL, failure_reason VARCHAR(60) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, order_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_payments_order_id ON payments (order_id)');
        $this->addSql('CREATE TABLE refunds (id UUID NOT NULL, amount_minor INT NOT NULL, currency VARCHAR(3) NOT NULL, reason VARCHAR(255) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, order_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_refunds_order_id ON refunds (order_id)');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEE9395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE payments ADD CONSTRAINT FK_65D29B328D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE refunds ADD CONSTRAINT FK_7EE53AD98D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE orders DROP CONSTRAINT FK_E52FFDEE9395C3F3');
        $this->addSql('ALTER TABLE payments DROP CONSTRAINT FK_65D29B328D9F6D38');
        $this->addSql('ALTER TABLE refunds DROP CONSTRAINT FK_7EE53AD98D9F6D38');
        $this->addSql('DROP TABLE customers');
        $this->addSql('DROP TABLE idempotency_keys');
        $this->addSql('DROP TABLE orders');
        $this->addSql('DROP TABLE payments');
        $this->addSql('DROP TABLE refunds');
    }
}
