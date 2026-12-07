DROP DATABASE IF EXISTS sga;
CREATE DATABASE sga CHARACTER SET utf8mb4;
USE sga;

-- ----------------------------
--  Tabelas-PAI
-- ----------------------------

-- RF002 (onde é armazenado os cargos existentes OBS: sera usado para verificar qual cargo deve ser cadastrado a pessoa...)
CREATE TABLE cargo(
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- RF003 (onde armazena o risco da pessoa OBS: pode ser alterado posteriormente)
CREATE TABLE risco(
    id INT AUTO_INCREMENT PRIMARY KEY,
    descricao VARCHAR(60) NOT NULL UNIQUE,
    prioridade INT NOT NULL DEFAULT 99
) ENGINE=InnoDB;

-- RF004 (onde armazena o estado civil da pessoa)
CREATE TABLE estado_civil(
    id INT AUTO_INCREMENT PRIMARY KEY,
    descricao VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- RF005 (onde sera armazenados os estados)
CREATE TABLE estado(
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- RF006 (onde sera armazenada as cidades)
CREATE TABLE cidade(
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    estado_id INT NOT NULL,
    FOREIGN KEY (estado_id) REFERENCES estado(id)
) ENGINE=InnoDB;

-- RF001 (salva os funcionários)
CREATE TABLE funcionario(
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL,
    sobrenome VARCHAR(80) NOT NULL,
    data_nascimento DATE NOT NULL,
    genero VARCHAR(20) NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE,
    cargo_id INT NOT NULL,
    numero_conselho VARCHAR(30) NOT NULL,
    cns CHAR(15) NOT NULL,
    celular VARCHAR(15) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    status VARCHAR(255) NOT NULL,
    data_cadastro DATE NOT NULL,
    perfil ENUM('Administrador','Recepcionista','Enfermeiro','Medico') NOT NULL,
    FOREIGN KEY (cargo_id) REFERENCES cargo(id)
) ENGINE=InnoDB;

-- RF008 (salvar pacientes cadastrados no sistema)
CREATE TABLE paciente(
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    cns CHAR(15) NOT NULL UNIQUE,
    data_nascimento DATE NOT NULL,
    genero VARCHAR(20) NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE,
    endereco VARCHAR(200) NOT NULL,
    estado_civil_id INT NOT NULL,
    telefone VARCHAR(15) NOT NULL,
    email VARCHAR(100) NOT NULL,
    naturalidade_id INT NOT NULL,
    nome_mae VARCHAR(120) NOT NULL,
    escolaridade VARCHAR(60) NULL,
    nome_escolaridade VARCHAR(120) NULL,
    FOREIGN KEY (estado_civil_id) REFERENCES estado_civil(id),
    FOREIGN KEY (naturalidade_id) REFERENCES cidade(id)
) ENGINE=InnoDB;

-- RF009 (salvar os atendimentos no sistema)
CREATE TABLE atendimento(
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    recepcionista_id INT NOT NULL,
    data_abertura DATETIME NOT NULL,
    situacao ENUM('Aguardando triagem','Aguardando consulta','Finalizado')
            NOT NULL DEFAULT 'Aguardando triagem',
    FOREIGN KEY (paciente_id) REFERENCES paciente(id),
    FOREIGN KEY (recepcionista_id) REFERENCES funcionario(id)
) ENGINE=InnoDB;

-- RF010 (salvar as triagens no sistema)

CREATE TABLE triagem(
    id INT AUTO_INCREMENT PRIMARY KEY,
    atendimento_id INT NOT NULL UNIQUE,
    enfermeiro_id INT NOT NULL,
    temperatura DECIMAL(4,1) NOT NULL,
    pressao_arterial VARCHAR(10) NOT NULL,
    frequencia_cardiaca INT NOT NULL,
    frequencia_respiratoria INT NOT NULL,
    glicemia INT NOT NULL,
    peso DECIMAL(5,2) NOT NULL,
    altura DECIMAL(3,2) NOT NULL,
    imc DECIMAL(5,2) NOT NULL,
    alergias VARCHAR(255) NOT NULL,
    comorbidades VARCHAR(255) NOT NULL,
    observacoes TEXT NOT NULL,
    risco_id INT NOT NULL,
    data_triagem DATETIME NOT NULL,
    FOREIGN KEY (atendimento_id) REFERENCES atendimento(id),
    FOREIGN KEY (enfermeiro_id) REFERENCES funcionario(id),
    FOREIGN KEY (risco_id) REFERENCES risco(id)
) ENGINE=InnoDB;

-- RF011 (salvar as consultas)
CREATE TABLE consulta(
    id INT AUTO_INCREMENT PRIMARY KEY,
    atendimento_id INT NOT NULL UNIQUE,
    medico_id INT NOT NULL,
    queixa_principal TEXT NOT NULL,
    anamnese TEXT NOT NULL,
    cid VARCHAR(10) NOT NULL,
    diagnostico VARCHAR(200) NOT NULL,
    relato_diagnostico TEXT NOT NULL,
    medicamento TEXT NOT NULL,
    data_atendimento DATE NOT NULL,
    horario_final TIME NOT NULL,
    FOREIGN KEY (atendimento_id) REFERENCES atendimento(id),
    FOREIGN KEY (medico_id) REFERENCES funcionario(id)
) ENGINE=InnoDB;

INSERT INTO cargo (nome) VALUES
('Administrador de Sistemas'), ('Recepcionista'), ('Enfermeiro(a)'), ('Médico(a)');

INSERT INTO risco (descricao, prioridade) VALUES
('EMERGÊNCIA', 1), ('URGENTE', 2), ('POUCO URGENTE', 3);

INSERT INTO estado_civil (descricao) VALUES
('Solteiro(a)'), ('Casado(a)'), ('Divorciado(a)'), ('Viúvo(a)'), ('União estável');

INSERT INTO estado (nome) VALUES
('Acre'),('Alagoas'),('Amapá'),('Amazonas'),('Bahia'),('Ceará'),('Distrito Federal'),
('Espírito Santo'),('Goiás'),('Maranhão'),('Mato Grosso'),('Mato Grosso do Sul'),
('Minas Gerais'),('Pará'),('Paraíba'),('Paraná'),('Pernambuco'),('Piauí'),
('Rio de Janeiro'),('Rio Grande do Norte'),('Rio Grande do Sul'),('Rondônia'),
('Roraima'),('Santa Catarina'),('São Paulo'),('Sergipe'),('Tocantins');

INSERT INTO cidade (nome, estado_id) VALUES
('Fortaleza', 6), ('Caucaia', 6), ('Maracanaú', 6), ('Sobral', 6),
('Juazeiro do Norte', 6), ('Crato', 6), ('Quixadá', 6), ('Iguatu', 6);
