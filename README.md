# INSTRUCTIONS

1. Unzip & copy .env

2. I have created Two Assistant file in App\Assistants namespace

3. One for Tow files of TransalliancePdfAssistance and One for Ziegler psf fileextract

4. I have create some Services in App\Services namespace ans toose are initialized in the Respected Assitant Class.

5. Run composer install

6. From tinker CLI run to extract info from the sample four pdf files that were attached to the email

 - process_pdf('storage/pdf_client_test/TransalliancePdfAssistance_1.pdf')
 - process_pdf('storage/pdf_client_test/TransalliancePdfAssistance_2.pdf')

 - process_pdf('storage/pdf_client_test/Ziegler1.pdf')
 - process_pdf('storage/pdf_client_test/Ziegler2.pdf')


# ** Four sample PDF files are stored in strage/pdf_client_test directory
# ** Some info may be mismatched as some key words from the invoice are unfamiliar to me.

# =========================== Thank You. =======================================



# SETUP

1. install PHP (version >= 8.1)

2. install Composer (https://getcomposer.org)

3. copy file `.env.example` to `.env`

3. install Poppler
    - see instructions at https://github.com/spatie/pdf-to-text?tab=readme-ov-file#requirements
    - for Windows, see https://github.com/oschwartz10612/poppler-windows
    - if using a custom installation of Poppler, edit the `.env` file and change the
      `PDFTOTEXT_PATH` variable to point to the `pdftotext` executable

4. run:
```shell
composer install
```

5. start Tinker console:
```shell
php artisan tinker
```


