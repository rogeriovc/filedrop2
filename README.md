# FileDrop2: Ferramentas de Manipulação de Arquivos Locais

## Visão Geral

O FileDrop2 é um conjunto de ferramentas web para manipulação de arquivos, desenvolvido para operar localmente via XAMPP. Ele oferece funcionalidades para processar imagens e PDFs, garantindo privacidade e controle total sobre seus dados. Todas as ferramentas funcionam perfeitamente tanto no ambiente local (notebook) quanto em dispositivos móveis (celular) conectados à mesma rede Wi-Fi.

## Funcionalidades

O projeto inclui as seguintes ferramentas:

1.  **Imagens para PDF:** Converte uma ou mais imagens em um único documento PDF.
2.  **Texto para PDF:** Transforma texto digitado ou colado em um PDF formatado.
3.  **Juntar PDFs:** Mescla múltiplos arquivos PDF em um só, respeitando a ordem de envio.
4.  **Converter Imagem:** Altera o formato de imagens (JPG, PNG, WEBP, BMP, GIF).
5.  **Comprimir Imagem:** Reduz o tamanho de arquivos de imagem para otimização.
6.  **Comprimir PDF:** Otimiza PDFs para reduzir seu tamanho, reprocessando imagens embutidas.

## Tecnologias Principais

-   **Backend:** PHP (XAMPP)
-   **Frontend:** HTML, CSS, JavaScript
-   **Manipulação de PDF:** FPDI (para mesclagem), Ghostscript (para compressão)

## Instalação e Configuração

1.  **XAMPP:** Instale o XAMPP no seu sistema operacional (Windows, Linux, macOS).
2.  **Diretório do Projeto:** Copie a pasta `filedrop2` para `C:\xampp\htdocs\` (ou o diretório `htdocs` equivalente do seu XAMPP).
3.  **Composer:** Abra o terminal na pasta `filedrop2` e execute `composer install` para instalar as dependências PHP (FPDI e FPDF).
4.  **Ghostscript (Apenas para Comprimir PDF):** Baixe e instale o Ghostscript (versão 10.07.0 ou superior) em seu sistema. O script `compress_pdf.php` tentará localizá-lo automaticamente.

## Acesso e Uso

### No PC (Localhost)

Abra seu navegador e acesse: `http://localhost/filedrop2/`

### No Celular (Via IP da Rede Local)

Para acessar via celular, siga estas configurações essenciais:

1.  **Obtenha o IP do seu Notebook:** No Windows, abra o Prompt de Comando e digite `ipconfig`. Procure pelo "Endereço IPv4" da sua conexão Wi-Fi (ex: `192.168.15.4`).
2.  **Rede Particular:** No seu notebook, configure sua rede Wi-Fi como "Particular" (ou Privada) nas configurações de Rede e Internet do Windows.
3.  **Firewall do Windows:** Permita o "Apache HTTP Server" no Firewall do Windows para redes "Privada" e "Pública". Crie uma regra de entrada para a porta TCP `80` e `443`.
4.  **Configuração do Apache (httpd.conf):** No painel do XAMPP, abra `httpd.conf` e adicione (ou ajuste) as seguintes linhas no final do arquivo para otimizar a estabilidade de conexão:
    ```apache
    <IfModule mpm_winnt_module>
       ThreadStackSize 8388608
    </IfModule>
    KeepAlive On
    MaxKeepAliveRequests 100
    KeepAliveTimeout 15
    ```
5.  **Configuração do Apache (httpd-xampp.conf):** No painel do XAMPP, abra `httpd-xampp.conf` e localize a linha `Require local`. Altere-a para `Require all granted`.
6.  **Reinicie o Apache** no painel do XAMPP após qualquer alteração nos arquivos de configuração.
7.  **Acesse no Celular:** Abra o navegador (recomenda-se Google Chrome) no seu celular e digite: `http://<SEU_IP_DO_NOTEBOOK>/filedrop2/`.

## Observações Importantes

-   **Estabilidade no Celular:** Para garantir a máxima estabilidade em conexões Wi-Fi, o projeto utiliza uma técnica de conversão de arquivos para **Base64** no frontend antes do envio. Isso evita problemas de "conexão caiu" que são comuns com uploads binários diretos em redes instáveis.
-   **Compatibilidade de PDF (Juntar PDFs):** A biblioteca FPDI (versão gratuita) pode ter dificuldades com PDFs muito novos ou com técnicas de compressão avançadas. Se encontrar erros ao juntar PDFs, tente abrir o PDF problemático no Google Chrome do seu notebook e use a opção "Imprimir" > "Salvar como PDF" para gerar uma versão mais compatível.

--- 
