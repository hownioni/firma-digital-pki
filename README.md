# Firma Digital — PKI interna (Sistemas Operativos, Tema VI)

Aplicación web en **PHP 8 + MariaDB** que implementa un esquema de firma digital interno:

- El **administrador** es la autoridad certificadora: genera su par de llaves RSA y un certificado **autofirmado**.
- Cada **usuario** genera su par de llaves y una solicitud de certificado (**CSR**); el administrador la **firma** con su llave privada.
- El usuario **firma una solicitud de empleo** con su llave privada y adjunta su certificado.
- El administrador **revisa** cada solicitud con dos verificaciones independientes: la **firma** del documento y la **cadena de confianza** del certificado.

**Ninguna llave privada se almacena**: se generan en memoria, se envían al navegador para descargarse y se descartan. Cuando se necesitan para firmar, el titular sube el archivo y se usa solo durante esa petición.

## Requisitos

- PHP ≥ 8.1 con las extensiones `openssl` y `pdo_mysql`.
- MariaDB ≥ 10.5 (o MySQL 8).

## Instalación

```bash
# 1. Usuario de base de datos (como root de MariaDB)
sudo mariadb -e "CREATE USER IF NOT EXISTS 'firma'@'localhost' IDENTIFIED BY 'firma';
                 GRANT ALL ON firma_digital.* TO 'firma'@'localhost';"

# 2. Crear la base de datos y sus tablas
mariadb -ufirma -pfirma < sql/schema.sql

# 3. Levantar el servidor (si pdo_mysql no está habilitado en php.ini, -d lo carga)
php -d extension=pdo_mysql -S localhost:8000 -t public
```

Abre <http://localhost:8000>. La conexión se configura con las variables de entorno
`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` (ver `config.php`).

## Uso

1. **Administrador → Certificado raíz**: captura tus datos y genera. Se descargan `admin_llave_privada.pem`, `admin_llave_publica.pem` y `admin_certificado.crt`.
2. **Usuario → Generar mis llaves**: se descargan tu llave privada, tu llave pública y tu CSR. La solicitud queda *pendiente*.
3. **Administrador → Aprobar certificados**: selecciona las solicitudes, sube `admin_llave_privada.pem` y fírmalas.
4. **Usuario → Mi certificado**: consulta con tu correo y descarga tu `*_certificado.crt`.
5. **Solicitud de empleo**: llena el formulario, sube tu llave privada y tu certificado, y envía.
6. **Administrador → Revisar solicitudes**: verás por separado si la firma es válida y si el certificado fue emitido por el administrador vigente.

## Estructura

```
public/            punto de entrada web (index.php, api.php, CSS y JS)
views/             plantillas HTML de cada panel
src/Pki/           FirmaElectronica (abstracta) → FirmaElectronicaAdmin / FirmaElectronicaUser,
                   CertificadoX509, Identidad, VerificadorCadena, ResultadoVerificacion
src/Modelo/        Administrador, Usuario, CertificadoUsuario, SolicitudEmpleo
src/Datos/         Database (PDO) y repositorios por tabla
src/Controlador/   un controlador por panel
src/Http/          Peticion, Respuesta, ArchivoDescarga
sql/schema.sql     script de creación de la base de datos
docs/eer.*         diagrama entidad-relación
```

## Parámetros criptográficos

| Parámetro | Valor |
|---|---|
| Algoritmo de llave | RSA, 2048 bits |
| Resumen para CSR / certificados | SHA-512 |
| Vigencia de certificados | 1825 días (5 años) |
| Firma de documentos | RSA-SHA512, en hexadecimal |
| DN por defecto | MX · Chiapas · Tuxtla Gutierrez · Instituto Tecnológico de Tuxtla Gutiérrez |

Puedes comprobar la cadena con OpenSSL:

```bash
openssl verify -CAfile admin_certificado.crt juan_perez_certificado.crt
```
