USE [DIGITALIZATION_DB];
GO

IF OBJECT_ID(N'dbo.DIGITALIZATION_process_documents', N'U') IS NULL
BEGIN
    THROW 50001, 'Tabel dbo.DIGITALIZATION_process_documents belum ada di DIGITALIZATION_DB. Periksa schema database terlebih dahulu.', 1;
END;
GO

/* Membuat tabel video per halaman, tanpa mengubah tabel yang sudah ada. */
IF OBJECT_ID(N'dbo.DIGITALIZATION_process_page_videos', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.DIGITALIZATION_process_page_videos (
        id BIGINT IDENTITY(1,1) NOT NULL,
        document_id BIGINT NOT NULL,
        page_number INT NOT NULL,
        process_name NVARCHAR(255) NULL,
        video_path NVARCHAR(500) NOT NULL,
        original_name NVARCHAR(255) NOT NULL,
        mime_type NVARCHAR(100) NOT NULL CONSTRAINT DF_DIG_process_page_videos_mime DEFAULT N'video/mp4',
        file_size BIGINT NULL,
        created_at DATETIME2 NULL,
        updated_at DATETIME2 NULL,
        CONSTRAINT PK_DIGITALIZATION_process_page_videos PRIMARY KEY (id),
        CONSTRAINT FK_DIG_page_videos_documents FOREIGN KEY (document_id)
            REFERENCES dbo.DIGITALIZATION_process_documents(id) ON DELETE CASCADE,
        CONSTRAINT UQ_DIG_page_video_doc_page UNIQUE (document_id, page_number)
    );
END;
