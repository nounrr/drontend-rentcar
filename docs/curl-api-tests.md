# API curl tests

Tous les exemples ci-dessous sont prevus pour Windows PowerShell avec `curl.exe`.

## 1. Variables de base

```powershell
$BASE_URL = "http://127.0.0.1:8000/api"
$USER_EMAIL = "admin@example.com"
$USER_PASSWORD = "Password123!"
$CUSTOMER_EMAIL = "customer@example.com"
$CUSTOMER_PASSWORD = "Password123!"
```

## 2. Login user et recuperation du token

```powershell
$loginResponse = curl.exe -s -X POST "$BASE_URL/users/login" ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d '{"email":"admin@example.com","password":"Password123!"}'

$loginResponse
```

Copier la valeur `token` de la reponse JSON, puis:

```powershell
$USER_TOKEN = "COLLER_ICI_LE_TOKEN_USER"
```

## 3. Routes user sans token obligatoire

### Inscription user publique actuelle

```powershell
curl.exe -X POST "$BASE_URL/users/register" ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d '{"name":"System Admin","email":"admin@example.com","password":"Password123!","password_confirmation":"Password123!","phone":"0612345678","cin":"AB123456","job_title":"Administrateur"}'
```

### Forgot password user

```powershell
curl.exe -X POST "$BASE_URL/users/forgot-password" ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d '{"email":"admin@example.com"}'
```

### Reset password user

```powershell
curl.exe -X POST "$BASE_URL/users/reset-password" ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d '{"email":"admin@example.com","token":"RESET_TOKEN_RECU_PAR_EMAIL","password":"NewPassword123!","password_confirmation":"NewPassword123!"}'
```

## 4. Routes user avec token obligatoire

### Profil user connecte

```powershell
curl.exe -X GET "$BASE_URL/users/me" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN"
```

### Logout user

```powershell
curl.exe -X POST "$BASE_URL/users/logout" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN"
```

## 5. Login customer et recuperation du token

```powershell
$customerLoginResponse = curl.exe -s -X POST "$BASE_URL/customers/login" ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d '{"email":"customer@example.com","password":"Password123!"}'

$customerLoginResponse
```

Copier la valeur `token` de la reponse JSON, puis:

```powershell
$CUSTOMER_TOKEN = "COLLER_ICI_LE_TOKEN_CUSTOMER"
```

## 6. Routes customer sans token obligatoire

### Inscription customer

```powershell
curl.exe -X POST "$BASE_URL/customers/register" ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d '{"customer_code":"CUST-0001","first_name":"Mohamed","last_name":"Alaoui","email":"customer@example.com","password":"Password123!","password_confirmation":"Password123!","phone":"0623456789","school_name":"Lycee Hassan II","class_name":"1ere Bac","city":"Tanger","address":"Tanger, Maroc","registered_at":"2026-04-07"}'
```

### Forgot password customer

```powershell
curl.exe -X POST "$BASE_URL/customers/forgot-password" ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d '{"email":"customer@example.com"}'
```

### Reset password customer

```powershell
curl.exe -X POST "$BASE_URL/customers/reset-password" ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d '{"email":"customer@example.com","token":"RESET_TOKEN_RECU_PAR_EMAIL","password":"NewPassword123!","password_confirmation":"NewPassword123!"}'
```

## 7. Routes customer avec token obligatoire

### Profil customer connecte

```powershell
curl.exe -X GET "$BASE_URL/customers/me" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $CUSTOMER_TOKEN"
```

### Logout customer

```powershell
curl.exe -X POST "$BASE_URL/customers/logout" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $CUSTOMER_TOKEN"
```

## 8. Routes admin avec token user obligatoire

Toutes les routes `/api/admin/*` exigent un token de user.
Un token customer doit retourner `403 Unauthorized token for users endpoint.`

### Lister les permissions

```powershell
curl.exe -X GET "$BASE_URL/admin/permissions" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN"
```

### Creer une permission

```powershell
curl.exe -X POST "$BASE_URL/admin/permissions" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN" ^
  -H "Content-Type: application/json" ^
  -d '{"name":"manage-users"}'
```

### Modifier une permission

```powershell
curl.exe -X PUT "$BASE_URL/admin/permissions/1" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN" ^
  -H "Content-Type: application/json" ^
  -d '{"name":"manage-library-users"}'
```

### Supprimer une permission

```powershell
curl.exe -X DELETE "$BASE_URL/admin/permissions/1" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN"
```

### Lister les roles

```powershell
curl.exe -X GET "$BASE_URL/admin/roles" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN"
```

### Creer un role avec permissions

```powershell
curl.exe -X POST "$BASE_URL/admin/roles" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN" ^
  -H "Content-Type: application/json" ^
  -d '{"name":"admin","permission_names":["manage-users","manage-library-users"]}'
```

### Modifier un role avec permissions

```powershell
curl.exe -X PUT "$BASE_URL/admin/roles/1" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN" ^
  -H "Content-Type: application/json" ^
  -d '{"name":"super-admin","permission_names":["manage-users","manage-library-users"]}'
```

### Remplacer les permissions d un role

```powershell
curl.exe -X PUT "$BASE_URL/admin/roles/1/permissions" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN" ^
  -H "Content-Type: application/json" ^
  -d '{"permission_names":["manage-users","manage-library-users"]}'
```

### Supprimer un role

```powershell
curl.exe -X DELETE "$BASE_URL/admin/roles/1" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN"
```

### Lister les users

```powershell
curl.exe -X GET "$BASE_URL/admin/users" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN"
```

### Creer un user avec token obligatoire

```powershell
curl.exe -X POST "$BASE_URL/admin/users" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN" ^
  -H "Content-Type: application/json" ^
  -d '{"name":"Controleur Bibliotheque","email":"controleur@example.com","password":"Password123!","password_confirmation":"Password123!","phone":"0634567890","cin":"CD987654","job_title":"Controleur","role_names":["admin"]}'
```

### Voir un user

```powershell
curl.exe -X GET "$BASE_URL/admin/users/1" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN"
```

### Modifier les roles d un user

```powershell
curl.exe -X PUT "$BASE_URL/admin/users/1/roles" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN" ^
  -H "Content-Type: application/json" ^
  -d '{"role_names":["super-admin"]}'
```

### Modifier les permissions directes d un user

```powershell
curl.exe -X PUT "$BASE_URL/admin/users/1/permissions" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $USER_TOKEN" ^
  -H "Content-Type: application/json" ^
  -d '{"permission_names":["manage-library-users"]}'
```

## 9. Test negatif avec token customer sur route admin

```powershell
curl.exe -X GET "$BASE_URL/admin/roles" ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer $CUSTOMER_TOKEN"
```

Resultat attendu: `403`.
