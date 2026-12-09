CREATE TABLE IF NOT EXISTS agents(

    agent_id INT PRIMARY KEY AUTO_INCREMENT,

    agent_code VARCHAR(20) NOT NULL UNIQUE,

    agent_first_name VARCHAR(50) NOT NULL,
    agent_middle_name VARCHAR(50) NULL,
    agent_last_name VARCHAR(50) NOT NULL,

    agent_position VARCHAR(50) NOT NULL,
    agent_contact_number VARCHAR(15) NOT NULL,
    agent_email VARCHAR(100) NULL,
    agent_address VARCHAR(150) NULL,

    agent_status ENUM('available','assigned','on_leave','inactive') NOT NULL
        DEFAULT 'available',

    agent_created_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    user_id INT NULL,

    CONSTRAINT fk_agents_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE SET NULL

)ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


CREATE TABLE IF NOT EXISTS baranggay(

    baranggay_id INT PRIMARY KEY AUTO_INCREMENT,

    baranggay_name VARCHAR(50) NOT NULL UNIQUE,
    baranggay_location VARCHAR(100) NOT NULL,
    area_description VARCHAR(100) NOT NULL,

    baranggay_captain VARCHAR(100) NULL,
    baranggay_contact_number VARCHAR(15) NULL,

    baranggay_created_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP

)ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS assignments(

    assignment_id INT AUTO_INCREMENT PRIMARY KEY,

    agent_id INT NOT NULL,
    baranggay_id INT NOT NULL,

    -- what the agent does and when
    shift_name ENUM('morning','afternoon','night','whole_day') NOT NULL,

    assignment_date TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    -- NULL = still assigned
    assignment_end_date TIMESTAMP NULL
        DEFAULT NULL,

    -- undercover identity used for surveillance
    cover_role VARCHAR(100) NULL,

    assignment_status ENUM('active','completed','cancelled') NOT NULL
        DEFAULT 'active',

    assignment_cancel_reason VARCHAR(255) NULL,

    assignment_updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    -- helper column: holds agent_id only while the assignment is active,
    -- otherwise NULL. The unique key below then blocks a 2nd active
    -- assignment for the same agent.
    active_agent_id INT
        GENERATED ALWAYS AS (
            IF(assignment_status = 'active', agent_id, NULL)
        ) VIRTUAL,

    CONSTRAINT uq_one_active_assignment UNIQUE (active_agent_id),

    CONSTRAINT fk_assignment_agent
        FOREIGN KEY (agent_id)
        REFERENCES agents(agent_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_assignment_baranggay
        FOREIGN KEY (baranggay_id)
        REFERENCES baranggay(baranggay_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT

)ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- Agents
INSERT INTO agents
    (agent_code, agent_first_name, agent_middle_name, agent_last_name, agent_position, agent_contact_number, agent_email, agent_address, agent_status)
VALUES
    ('AGT-001', 'Jelbier', 'B.', 'Bayantong', 'Solo investigator', '09181234561', 'jelbier@gmail.com', 'Dahilayan, North District', 'available'),
    ('AGT-002', 'Junber', 'B', 'Sapio', 'field agent', '09181234562', 'junbers@gmail.com', 'Sankanan, South District', 'available'),
    ('AGT-003', 'Matt', 'D.', 'Ernane', 'stand by agent', '09181234563', 'matt@gmail.com', 'Ticala, East District', 'available'),
    ('AGT-004', 'JV', 'L.', 'Espinosa', 'maligya haplas', '09181234564', 'jv@gmail.com', 'Lindaban, West District', 'available'),
    ('AGT-005', 'Neric', 'B.', 'Bahaynon', 'Mamalit ug cellphone', '09181234565', 'neric@gmail.com', 'Dahilayan, North District', 'available'),
    ('AGT-006', 'Gankris', 'C.', 'Modesto', 'Get away driver', '09181234566', 'ajadja@gmail.com', 'Sankanan, South District', 'available')
ON DUPLICATE KEY UPDATE
    agent_code = VALUES(agent_code);

-- Baranggays
INSERT INTO baranggay
    (baranggay_name, baranggay_location, area_description, baranggay_captain, baranggay_contact_number)
VALUES
    ('dahilayan',   'North District',  'Residential area',  'Cap. Sagonlay',    '09181234561'),
    ('Sankanan',    'South District',  'Commercial area',   'Cap. Salvo',    '09181234562'),
    ('ticala',      'East District',   'Industrial area',   'Cap. barzaga',   '09181234563'),
    ('lindaban',    'West District',   'Agricultural area', 'Cap. Tolentino', '09181234564')
ON DUPLICATE KEY UPDATE
    baranggay_name = VALUES(baranggay_name);

-- Assignments
INSERT INTO assignments
    (agent_id, baranggay_id, shift_name, assignment_date, assignment_end_date, assignment_status)
VALUES
    (1, 1, 'morning',   '2026-12-02 08:00:00', NULL,                    'active'),
    (2, 2, 'afternoon', '2026-12-02 13:00:00', NULL,                    'active'),
    (3, 3, 'night',     '2026-12-01 20:00:00', '2026-12-01 23:00:00', 'completed')
ON DUPLICATE KEY UPDATE
    assignment_status = VALUES(assignment_status);

CREATE TABLE IF NOT EXISTS accomplishments (
    accomplishment_id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT NOT NULL,
    assignment_id INT NULL,
    accomplishment_description VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_accomplishments_agent
        FOREIGN KEY (agent_id) REFERENCES agents(agent_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_accomplishments_assignment
        FOREIGN KEY (assignment_id) REFERENCES assignments(assignment_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
