<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261103132359 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Products, product discounts, coupons and orders.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE coupons (code VARCHAR(40) NOT NULL, kind VARCHAR(10) NOT NULL, value INT NOT NULL, currency VARCHAR(3) DEFAULT NULL, valid_from TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, valid_to TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, product_ids JSON NOT NULL, min_order_minor INT DEFAULT NULL, PRIMARY KEY (code))');
        $this->addSql('CREATE TABLE orders (id UUID NOT NULL, customer_id VARCHAR(64) NOT NULL, product_id VARCHAR(40) NOT NULL, currency VARCHAR(3) NOT NULL, coupon_code VARCHAR(64) DEFAULT NULL, quote_id VARCHAR(64) DEFAULT NULL, total_minor INT NOT NULL, lines JSON NOT NULL, status VARCHAR(20) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_orders_status_created_at ON orders (status, created_at)');
        $this->addSql('CREATE INDEX idx_orders_customer_id ON orders (customer_id)');
        $this->addSql('CREATE TABLE product_discounts (id VARCHAR(40) NOT NULL, product_id VARCHAR(40) NOT NULL, kind VARCHAR(10) NOT NULL, value INT NOT NULL, currency VARCHAR(3) DEFAULT NULL, valid_from TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, valid_to TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_product_discounts_product_id ON product_discounts (product_id)');
        $this->addSql('CREATE TABLE products (id VARCHAR(40) NOT NULL, name VARCHAR(120) NOT NULL, prices JSON NOT NULL, PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE coupons');
        $this->addSql('DROP TABLE orders');
        $this->addSql('DROP TABLE product_discounts');
        $this->addSql('DROP TABLE products');
    }
}
