USE [DIGITALIZATION_DB];
GO

IF OBJECT_ID(N'dbo.DIGITALIZATION_process_documents', N'U') IS NULL
    THROW 50001, 'Tabel dbo.DIGITALIZATION_process_documents belum ada.', 1;
GO

IF OBJECT_ID(N'dbo.DIGITALIZATION_process_page_names', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.DIGITALIZATION_process_page_names (
        id BIGINT IDENTITY(1,1) NOT NULL,
        document_id BIGINT NOT NULL,
        page_number INT NOT NULL,
        process_name NVARCHAR(255) NULL,
        detection_status NVARCHAR(20) NOT NULL CONSTRAINT DF_DIG_process_page_names_status DEFAULT N'pending',
        created_at DATETIME2 NULL,
        updated_at DATETIME2 NULL,
        CONSTRAINT PK_DIGITALIZATION_process_page_names PRIMARY KEY (id),
        CONSTRAINT FK_DIG_process_page_names_documents
            FOREIGN KEY (document_id) REFERENCES dbo.DIGITALIZATION_process_documents(id) ON DELETE CASCADE,
        CONSTRAINT UQ_DIG_process_page_names_doc_page UNIQUE (document_id, page_number)
    );

    CREATE INDEX IX_DIG_process_page_names_name
        ON dbo.DIGITALIZATION_process_page_names(process_name);
END;
GO
