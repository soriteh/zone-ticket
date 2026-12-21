-- Zone-Ticket — MySQL 8+
-- Gestion de distribution de tickets physiques préexistants.
-- IMPORTANT : aucune table ni procédure ne génère de codes ou tickets WiFi.
-- Les quantités sont suivies par forfait et par mouvements validés.

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','receiver','seller') NOT NULL,
  status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  phone VARCHAR(40) NULL,
  email VARCHAR(190) NULL,
  address VARCHAR(255) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE receivers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  display_name VARCHAR(160) NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_receivers_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE sellers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receiver_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  seller_code VARCHAR(40) NOT NULL UNIQUE,
  phone VARCHAR(40) NULL,
  status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_sellers_receiver FOREIGN KEY (receiver_id) REFERENCES receivers(id),
  CONSTRAINT fk_sellers_user FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_sellers_receiver_status (receiver_id, status)
) ENGINE=InnoDB;

CREATE TABLE wifi_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  duration_label VARCHAR(80) NULL,
  sale_price DECIMAL(15,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'GNF',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT chk_plan_price CHECK (sale_price >= 0)
) ENGINE=InnoDB;

CREATE TABLE supplier_receipts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_no VARCHAR(50) NOT NULL UNIQUE,
  supplier_id BIGINT UNSIGNED NOT NULL,
  receiver_id BIGINT UNSIGNED NOT NULL,
  received_at DATETIME NOT NULL,
  status ENUM('draft','validated','cancelled') NOT NULL DEFAULT 'draft',
  notes TEXT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  validated_by BIGINT UNSIGNED NULL,
  validated_at DATETIME NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_receipts_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  CONSTRAINT fk_receipts_receiver FOREIGN KEY (receiver_id) REFERENCES receivers(id),
  CONSTRAINT fk_receipts_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_receipts_validator FOREIGN KEY (validated_by) REFERENCES users(id),
  INDEX idx_receipts_receiver_date (receiver_id, received_at, status)
) ENGINE=InnoDB;

CREATE TABLE supplier_receipt_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_cost DECIMAL(15,2) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_receipt_lines_receipt FOREIGN KEY (receipt_id) REFERENCES supplier_receipts(id),
  CONSTRAINT fk_receipt_lines_plan FOREIGN KEY (plan_id) REFERENCES wifi_plans(id),
  CONSTRAINT chk_receipt_quantity CHECK (quantity > 0),
  CONSTRAINT uq_receipt_plan UNIQUE (receipt_id, plan_id)
) ENGINE=InnoDB;

CREATE TABLE seller_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  allocation_no VARCHAR(50) NOT NULL UNIQUE,
  receiver_id BIGINT UNSIGNED NOT NULL,
  seller_id BIGINT UNSIGNED NOT NULL,
  allocated_at DATETIME NOT NULL,
  status ENUM('draft','validated','cancelled') NOT NULL DEFAULT 'draft',
  notes TEXT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  validated_by BIGINT UNSIGNED NULL,
  validated_at DATETIME NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_alloc_receiver FOREIGN KEY (receiver_id) REFERENCES receivers(id),
  CONSTRAINT fk_alloc_seller FOREIGN KEY (seller_id) REFERENCES sellers(id),
  CONSTRAINT fk_alloc_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_alloc_validator FOREIGN KEY (validated_by) REFERENCES users(id),
  INDEX idx_alloc_seller_date (seller_id, allocated_at, status)
) ENGINE=InnoDB;

CREATE TABLE seller_allocation_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  allocation_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_alloc_lines_header FOREIGN KEY (allocation_id) REFERENCES seller_allocations(id),
  CONSTRAINT fk_alloc_lines_plan FOREIGN KEY (plan_id) REFERENCES wifi_plans(id),
  CONSTRAINT chk_alloc_quantity CHECK (quantity > 0),
  CONSTRAINT uq_alloc_plan UNIQUE (allocation_id, plan_id)
) ENGINE=InnoDB;

CREATE TABLE seller_returns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_no VARCHAR(50) NOT NULL UNIQUE,
  seller_id BIGINT UNSIGNED NOT NULL,
  receiver_id BIGINT UNSIGNED NOT NULL,
  returned_at DATETIME NOT NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('draft','validated','cancelled') NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NOT NULL,
  validated_by BIGINT UNSIGNED NULL,
  validated_at DATETIME NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_returns_seller FOREIGN KEY (seller_id) REFERENCES sellers(id),
  CONSTRAINT fk_returns_receiver FOREIGN KEY (receiver_id) REFERENCES receivers(id),
  CONSTRAINT fk_returns_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_returns_validator FOREIGN KEY (validated_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE seller_return_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  CONSTRAINT fk_return_lines_header FOREIGN KEY (return_id) REFERENCES seller_returns(id),
  CONSTRAINT fk_return_lines_plan FOREIGN KEY (plan_id) REFERENCES wifi_plans(id),
  CONSTRAINT chk_return_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE sales_reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_no VARCHAR(50) NOT NULL UNIQUE,
  seller_id BIGINT UNSIGNED NOT NULL,
  period_start DATETIME NOT NULL,
  period_end DATETIME NOT NULL,
  reported_at DATETIME NOT NULL,
  status ENUM('draft','validated','cancelled') NOT NULL DEFAULT 'draft',
  notes TEXT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  validated_by BIGINT UNSIGNED NULL,
  validated_at DATETIME NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_sales_seller FOREIGN KEY (seller_id) REFERENCES sellers(id),
  CONSTRAINT fk_sales_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_sales_validator FOREIGN KEY (validated_by) REFERENCES users(id),
  CONSTRAINT chk_sales_period CHECK (period_end >= period_start),
  INDEX idx_sales_seller_period (seller_id, period_start, period_end, status)
) ENGINE=InnoDB;

CREATE TABLE sales_report_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  quantity_sold INT UNSIGNED NOT NULL,
  unit_price DECIMAL(15,2) NOT NULL,
  gross_amount DECIMAL(15,2) NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_sales_lines_report FOREIGN KEY (report_id) REFERENCES sales_reports(id),
  CONSTRAINT fk_sales_lines_plan FOREIGN KEY (plan_id) REFERENCES wifi_plans(id),
  CONSTRAINT chk_sold_quantity CHECK (quantity_sold > 0),
  CONSTRAINT chk_sales_amounts CHECK (unit_price >= 0 AND gross_amount >= 0),
  INDEX idx_sales_lines_plan (plan_id)
) ENGINE=InnoDB;

CREATE TABLE seller_remittances (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  remittance_no VARCHAR(50) NOT NULL UNIQUE,
  seller_id BIGINT UNSIGNED NOT NULL,
  receiver_id BIGINT UNSIGNED NOT NULL,
  paid_at DATETIME NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'GNF',
  payment_method ENUM('cash','mobile_money','bank_transfer','other') NOT NULL DEFAULT 'cash',
  reference VARCHAR(120) NULL,
  status ENUM('draft','validated','cancelled') NOT NULL DEFAULT 'draft',
  notes TEXT NULL,
  received_by BIGINT UNSIGNED NOT NULL,
  validated_at DATETIME NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_remit_seller FOREIGN KEY (seller_id) REFERENCES sellers(id),
  CONSTRAINT fk_remit_receiver FOREIGN KEY (receiver_id) REFERENCES receivers(id),
  CONSTRAINT fk_remit_user FOREIGN KEY (received_by) REFERENCES users(id),
  CONSTRAINT chk_remit_amount CHECK (amount > 0),
  INDEX idx_remit_seller_date (seller_id, paid_at, status)
) ENGINE=InnoDB;

CREATE TABLE remittance_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  remittance_id BIGINT UNSIGNED NOT NULL,
  sales_line_id BIGINT UNSIGNED NOT NULL,
  allocated_amount DECIMAL(15,2) NOT NULL,
  created_at TIMESTAMP NULL,
  CONSTRAINT fk_remit_alloc_remittance FOREIGN KEY (remittance_id) REFERENCES seller_remittances(id),
  CONSTRAINT fk_remit_alloc_sales_line FOREIGN KEY (sales_line_id) REFERENCES sales_report_lines(id),
  CONSTRAINT chk_remit_alloc_amount CHECK (allocated_amount > 0),
  INDEX idx_remit_alloc_sales_line (sales_line_id)
) ENGINE=InnoDB;

CREATE TABLE commission_rules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  beneficiary_type ENUM('seller','receiver') NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  calculation_basis ENUM('per_ticket_sold','per_ticket_paid','percent_sold_amount','percent_paid_amount') NOT NULL,
  fixed_amount DECIMAL(15,2) NULL,
  rate_percent DECIMAL(7,4) NULL,
  valid_from DATE NOT NULL,
  valid_to DATE NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_commission_plan FOREIGN KEY (plan_id) REFERENCES wifi_plans(id),
  CONSTRAINT fk_commission_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT chk_commission_rule CHECK (
    (calculation_basis IN ('per_ticket_sold','per_ticket_paid') AND fixed_amount IS NOT NULL AND fixed_amount >= 0)
    OR
    (calculation_basis IN ('percent_sold_amount','percent_paid_amount') AND rate_percent IS NOT NULL AND rate_percent >= 0)
  ),
  INDEX idx_commission_lookup (beneficiary_type, plan_id, status, valid_from, valid_to)
) ENGINE=InnoDB;

CREATE TABLE commission_statements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  statement_no VARCHAR(50) NOT NULL UNIQUE,
  beneficiary_type ENUM('seller','receiver') NOT NULL,
  beneficiary_id BIGINT UNSIGNED NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
  status ENUM('draft','validated','paid','cancelled') NOT NULL DEFAULT 'draft',
  calculated_by BIGINT UNSIGNED NOT NULL,
  validated_at DATETIME NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_commission_statement_user FOREIGN KEY (calculated_by) REFERENCES users(id),
  CONSTRAINT chk_commission_period CHECK (period_end >= period_start),
  INDEX idx_commission_statement_period (beneficiary_type, beneficiary_id, period_start, period_end)
) ENGINE=InnoDB;

CREATE TABLE commission_statement_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  statement_id BIGINT UNSIGNED NOT NULL,
  rule_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  source_type ENUM('sales','remittance') NOT NULL,
  source_id BIGINT UNSIGNED NOT NULL,
  eligible_quantity DECIMAL(14,3) NOT NULL DEFAULT 0,
  calculation_base DECIMAL(15,2) NOT NULL DEFAULT 0,
  applied_rate DECIMAL(15,4) NOT NULL DEFAULT 0,
  commission_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL,
  CONSTRAINT fk_commission_line_statement FOREIGN KEY (statement_id) REFERENCES commission_statements(id),
  CONSTRAINT fk_commission_line_rule FOREIGN KEY (rule_id) REFERENCES commission_rules(id),
  CONSTRAINT fk_commission_line_plan FOREIGN KEY (plan_id) REFERENCES wifi_plans(id),
  INDEX idx_commission_line_source (source_type, source_id)
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_type ENUM('receiver','seller') NOT NULL,
  owner_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  movement_type ENUM('supplier_receipt','seller_allocation_out','seller_allocation_in','seller_sale','seller_return_out','receiver_return_in','supplier_return_out','adjustment_in','adjustment_out','reversal') NOT NULL,
  quantity_delta INT NOT NULL,
  source_type VARCHAR(60) NOT NULL,
  source_id BIGINT UNSIGNED NOT NULL,
  occurred_at DATETIME NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL,
  CONSTRAINT fk_stock_plan FOREIGN KEY (plan_id) REFERENCES wifi_plans(id),
  CONSTRAINT fk_stock_user FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT chk_stock_delta CHECK (quantity_delta <> 0),
  INDEX idx_stock_owner_plan (owner_type, owner_id, plan_id, occurred_at),
  INDEX idx_stock_source (source_type, source_id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(80) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  before_data JSON NULL,
  after_data JSON NULL,
  reason VARCHAR(255) NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_audit_entity (entity_type, entity_id, created_at),
  INDEX idx_audit_user_date (user_id, created_at)
) ENGINE=InnoDB;

-- Vues de synthèse : ne jamais saisir manuellement les soldes de stock.
CREATE VIEW v_stock_by_owner_plan AS
SELECT owner_type, owner_id, plan_id, SUM(quantity_delta) AS quantity_on_hand
FROM stock_movements
GROUP BY owner_type, owner_id, plan_id;

-- La validation des documents doit créer les mouvements correspondants dans
-- une même transaction SQL que le changement d'état du document.
-- Les services applicatifs doivent aussi vérifier :
-- 1) le stock receveur avant attribution ;
-- 2) le stock vendeur avant vente/retour ;
-- 3) le montant affecté <= montant du versement ;
-- 4) les affectations cumulées à une ligne de vente <= montant dû de cette ligne ;
-- 5) la quantité équivalente réglée = quantity_sold * LEAST(1,
--    montant affecté validé / montant dû), par forfait et ligne de vente.
--    Conserver les fractions pour calculer les commissions au prorata des paiements partiels.
