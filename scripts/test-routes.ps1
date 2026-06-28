$ErrorActionPreference = 'Stop'

function Add-Result {
    param([string]$Route, [string]$Method, [string]$Result, [string]$Detail)

    [PSCustomObject]@{
        Route = $Route
        Method = $Method
        Result = $Result
        Detail = $Detail
    }
}

function Invoke-JsonRequest {
    param(
        [string]$Method,
        [string]$Url,
        [object]$Body = $null,
        [hashtable]$Headers = @{}
    )

    $params = @{
        Method = $Method
        Uri = $Url
        Headers = $Headers
    }

    if ($null -ne $Body) {
        $params['ContentType'] = 'application/json'
        $params['Body'] = ($Body | ConvertTo-Json -Depth 10 -Compress)
    }

    try {
        $response = Invoke-RestMethod @params

        return @{
            Ok = $true
            Status = 200
            Data = $response
        }
    }
    catch {
        $statusCode = 0
        $content = $_.Exception.Message

        if ($_.Exception.Response) {
            $statusCode = [int]$_.Exception.Response.StatusCode
            $reader = New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream())
            $content = $reader.ReadToEnd()
            $reader.Close()
        }

        return @{
            Ok = $false
            Status = $statusCode
            Data = $content
        }
    }
}

$base = 'http://127.0.0.1:8000/api'
$timestamp = Get-Date -Format 'yyyyMMddHHmmss'
$adminEmail = "admin.$timestamp@example.com"
$adminPassword = 'Password123!'
$customerEmail = "customer.$timestamp@example.com"
$customerPassword = 'Password123!'
$adminCin = "AB$($timestamp.Substring($timestamp.Length - 6))"
$staffCin = "CD$($timestamp.Substring($timestamp.Length - 6))"
$results = @()
$logPath = 'c:\Users\med\Desktop\smartlocation\backend\storage\logs\laravel.log'

if (Test-Path $logPath) {
    Clear-Content $logPath
}

$userRegister = Invoke-JsonRequest -Method 'POST' -Url "$base/users/register" -Headers @{ Accept = 'application/json' } -Body @{
    name = 'Admin Test'
    email = $adminEmail
    password = $adminPassword
    password_confirmation = $adminPassword
    phone = '0612345678'
    cin = $adminCin
    job_title = 'Administrateur'
}
$results += Add-Result '/api/users/register' 'POST' $(if ($userRegister.Ok) { 'success' } else { 'error' }) $(if ($userRegister.Ok) { '201 created' } else { "HTTP $($userRegister.Status) $($userRegister.Data)" })

$userLogin = Invoke-JsonRequest -Method 'POST' -Url "$base/users/login" -Headers @{ Accept = 'application/json' } -Body @{ email = $adminEmail; password = $adminPassword }
$userToken = if ($userLogin.Ok) { $userLogin.Data.token } else { $null }
$results += Add-Result '/api/users/login' 'POST' $(if ($userLogin.Ok -and $userToken) { 'success' } else { 'error' }) $(if ($userLogin.Ok -and $userToken) { 'token received' } else { "HTTP $($userLogin.Status) $($userLogin.Data)" })

$userMe = Invoke-JsonRequest -Method 'GET' -Url "$base/users/me" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/users/me' 'GET' $(if ($userMe.Ok) { 'success' } else { 'error' }) $(if ($userMe.Ok) { 'authenticated user returned' } else { "HTTP $($userMe.Status) $($userMe.Data)" })

$userForgot = Invoke-JsonRequest -Method 'POST' -Url "$base/users/forgot-password" -Headers @{ Accept = 'application/json' } -Body @{ email = $adminEmail }
$results += Add-Result '/api/users/forgot-password' 'POST' $(if ($userForgot.Ok) { 'success' } else { 'error' }) $(if ($userForgot.Ok) { 'reset mail triggered' } else { "HTTP $($userForgot.Status) $($userForgot.Data)" })

$userResetToken = $null
if (Test-Path $logPath) {
    $logContent = [string](Get-Content $logPath -Raw)
    if ($null -eq $logContent) {
        $logContent = ''
    }
    $escapedEmail = [uri]::EscapeDataString($adminEmail)
    $pattern = "reset-password/user\?token=([^&\s]+)(?:&amp;|&)email=$([regex]::Escape($escapedEmail))"
    $match = [regex]::Matches($logContent, $pattern) | Select-Object -Last 1
    if ($null -ne $match) {
        $userResetToken = $match.Groups[1].Value
    }
}
$userReset = @{ Ok = $false; Status = 0; Data = 'reset token not found in log' }
if ($userResetToken) {
    $newPassword = 'NewPassword123!'
    $userReset = Invoke-JsonRequest -Method 'POST' -Url "$base/users/reset-password" -Headers @{ Accept = 'application/json' } -Body @{ email = $adminEmail; token = $userResetToken; password = $newPassword; password_confirmation = $newPassword }
    if ($userReset.Ok) {
        $adminPassword = $newPassword
    }
}
$results += Add-Result '/api/users/reset-password' 'POST' $(if ($userReset.Ok) { 'success' } else { 'error' }) $(if ($userReset.Ok) { 'password reset completed' } else { $userReset.Data })

$customerRegister = Invoke-JsonRequest -Method 'POST' -Url "$base/customers/register" -Headers @{ Accept = 'application/json' } -Body @{
    customer_code = "CUST-$timestamp"
    first_name = 'Mohamed'
    last_name = 'Alaoui'
    email = $customerEmail
    password = $customerPassword
    password_confirmation = $customerPassword
    phone = '0623456789'
    school_name = 'Lycee Hassan II'
    class_name = '1ere Bac'
    city = 'Tanger'
    address = 'Tanger, Maroc'
    registered_at = '2026-04-07'
}
$results += Add-Result '/api/customers/register' 'POST' $(if ($customerRegister.Ok) { 'success' } else { 'error' }) $(if ($customerRegister.Ok) { '201 created' } else { "HTTP $($customerRegister.Status) $($customerRegister.Data)" })

$customerLogin = Invoke-JsonRequest -Method 'POST' -Url "$base/customers/login" -Headers @{ Accept = 'application/json' } -Body @{ email = $customerEmail; password = $customerPassword }
$customerToken = if ($customerLogin.Ok) { $customerLogin.Data.token } else { $null }
$results += Add-Result '/api/customers/login' 'POST' $(if ($customerLogin.Ok -and $customerToken) { 'success' } else { 'error' }) $(if ($customerLogin.Ok -and $customerToken) { 'token received' } else { "HTTP $($customerLogin.Status) $($customerLogin.Data)" })

$customerMe = Invoke-JsonRequest -Method 'GET' -Url "$base/customers/me" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $customerToken" }
$results += Add-Result '/api/customers/me' 'GET' $(if ($customerMe.Ok) { 'success' } else { 'error' }) $(if ($customerMe.Ok) { 'authenticated customer returned' } else { "HTTP $($customerMe.Status) $($customerMe.Data)" })

$customerForgot = Invoke-JsonRequest -Method 'POST' -Url "$base/customers/forgot-password" -Headers @{ Accept = 'application/json' } -Body @{ email = $customerEmail }
$results += Add-Result '/api/customers/forgot-password' 'POST' $(if ($customerForgot.Ok) { 'success' } else { 'error' }) $(if ($customerForgot.Ok) { 'reset mail triggered' } else { "HTTP $($customerForgot.Status) $($customerForgot.Data)" })

$customerResetToken = $null
if (Test-Path $logPath) {
    $logContent = [string](Get-Content $logPath -Raw)
    if ($null -eq $logContent) {
        $logContent = ''
    }
    $escapedCustomerEmail = [uri]::EscapeDataString($customerEmail)
    $patternCustomer = "reset-password/customer\?token=([^&\s]+)(?:&amp;|&)email=$([regex]::Escape($escapedCustomerEmail))"
    $matchCustomer = [regex]::Matches($logContent, $patternCustomer) | Select-Object -Last 1
    if ($null -ne $matchCustomer) {
        $customerResetToken = $matchCustomer.Groups[1].Value
    }
}
$customerReset = @{ Ok = $false; Status = 0; Data = 'reset token not found in log' }
if ($customerResetToken) {
    $newCustomerPassword = 'NewPassword123!'
    $customerReset = Invoke-JsonRequest -Method 'POST' -Url "$base/customers/reset-password" -Headers @{ Accept = 'application/json' } -Body @{ email = $customerEmail; token = $customerResetToken; password = $newCustomerPassword; password_confirmation = $newCustomerPassword }
    if ($customerReset.Ok) {
        $customerPassword = $newCustomerPassword
    }
}
$results += Add-Result '/api/customers/reset-password' 'POST' $(if ($customerReset.Ok) { 'success' } else { 'error' }) $(if ($customerReset.Ok) { 'password reset completed' } else { $customerReset.Data })

$permCreate1 = Invoke-JsonRequest -Method 'POST' -Url "$base/admin/permissions" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" } -Body @{ name = "manage-users-$timestamp" }
$permId1 = if ($permCreate1.Ok) { $permCreate1.Data.permission.id } else { $null }
$permName1 = if ($permCreate1.Ok) { $permCreate1.Data.permission.name } else { $null }
$results += Add-Result '/api/admin/permissions' 'POST' $(if ($permCreate1.Ok) { 'success' } else { 'error' }) $(if ($permCreate1.Ok) { "permission $permName1 created" } else { "HTTP $($permCreate1.Status) $($permCreate1.Data)" })

$permList = Invoke-JsonRequest -Method 'GET' -Url "$base/admin/permissions" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/admin/permissions' 'GET' $(if ($permList.Ok) { 'success' } else { 'error' }) $(if ($permList.Ok) { 'permissions listed' } else { "HTTP $($permList.Status) $($permList.Data)" })

$permShow = Invoke-JsonRequest -Method 'GET' -Url "$base/admin/permissions/$permId1" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/admin/permissions/{permission}' 'GET' $(if ($permShow.Ok) { 'success' } else { 'error' }) $(if ($permShow.Ok) { 'permission details returned' } else { "HTTP $($permShow.Status) $($permShow.Data)" })

$permUpdate = Invoke-JsonRequest -Method 'PUT' -Url "$base/admin/permissions/$permId1" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" } -Body @{ name = "manage-library-users-$timestamp" }
$updatedPermName = if ($permUpdate.Ok) { $permUpdate.Data.permission.name } else { $null }
$results += Add-Result '/api/admin/permissions/{permission}' 'PUT' $(if ($permUpdate.Ok) { 'success' } else { 'error' }) $(if ($permUpdate.Ok) { "permission renamed to $updatedPermName" } else { "HTTP $($permUpdate.Status) $($permUpdate.Data)" })

$permCreate2 = Invoke-JsonRequest -Method 'POST' -Url "$base/admin/permissions" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" } -Body @{ name = "manage-borrows-$timestamp" }
$permId2 = if ($permCreate2.Ok) { $permCreate2.Data.permission.id } else { $null }
$permName2 = if ($permCreate2.Ok) { $permCreate2.Data.permission.name } else { $null }

$roleCreate = Invoke-JsonRequest -Method 'POST' -Url "$base/admin/roles" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" } -Body @{ name = "admin-$timestamp"; permission_names = @($updatedPermName, $permName2) }
$roleId = if ($roleCreate.Ok) { $roleCreate.Data.role.id } else { $null }
$roleName = if ($roleCreate.Ok) { $roleCreate.Data.role.name } else { $null }
$results += Add-Result '/api/admin/roles' 'POST' $(if ($roleCreate.Ok) { 'success' } else { 'error' }) $(if ($roleCreate.Ok) { "role $roleName created" } else { "HTTP $($roleCreate.Status) $($roleCreate.Data)" })

$roleList = Invoke-JsonRequest -Method 'GET' -Url "$base/admin/roles" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/admin/roles' 'GET' $(if ($roleList.Ok) { 'success' } else { 'error' }) $(if ($roleList.Ok) { 'roles listed' } else { "HTTP $($roleList.Status) $($roleList.Data)" })

$roleShow = Invoke-JsonRequest -Method 'GET' -Url "$base/admin/roles/$roleId" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/admin/roles/{role}' 'GET' $(if ($roleShow.Ok) { 'success' } else { 'error' }) $(if ($roleShow.Ok) { 'role details returned' } else { "HTTP $($roleShow.Status) $($roleShow.Data)" })

$roleUpdate = Invoke-JsonRequest -Method 'PUT' -Url "$base/admin/roles/$roleId" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" } -Body @{ name = "super-admin-$timestamp"; permission_names = @($updatedPermName) }
$updatedRoleName = if ($roleUpdate.Ok) { $roleUpdate.Data.role.name } else { $null }
$results += Add-Result '/api/admin/roles/{role}' 'PUT' $(if ($roleUpdate.Ok) { 'success' } else { 'error' }) $(if ($roleUpdate.Ok) { "role renamed to $updatedRoleName" } else { "HTTP $($roleUpdate.Status) $($roleUpdate.Data)" })

$roleSyncPerms = Invoke-JsonRequest -Method 'PUT' -Url "$base/admin/roles/$roleId/permissions" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" } -Body @{ permission_names = @($updatedPermName, $permName2) }
$results += Add-Result '/api/admin/roles/{role}/permissions' 'PUT' $(if ($roleSyncPerms.Ok) { 'success' } else { 'error' }) $(if ($roleSyncPerms.Ok) { 'role permissions synced' } else { "HTTP $($roleSyncPerms.Status) $($roleSyncPerms.Data)" })

$adminUsersList = Invoke-JsonRequest -Method 'GET' -Url "$base/admin/users" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/admin/users' 'GET' $(if ($adminUsersList.Ok) { 'success' } else { 'error' }) $(if ($adminUsersList.Ok) { 'users listed' } else { "HTTP $($adminUsersList.Status) $($adminUsersList.Data)" })

$adminUserCreate = Invoke-JsonRequest -Method 'POST' -Url "$base/admin/users" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" } -Body @{
    name = 'Controleur Bibliotheque'
    email = "controleur.$timestamp@example.com"
    password = 'Password123!'
    password_confirmation = 'Password123!'
    phone = '0634567890'
    cin = $staffCin
    job_title = 'Controleur'
    role_names = @($updatedRoleName)
}
$newUserId = if ($adminUserCreate.Ok) { $adminUserCreate.Data.user.id } else { $null }
$results += Add-Result '/api/admin/users' 'POST' $(if ($adminUserCreate.Ok) { 'success' } else { 'error' }) $(if ($adminUserCreate.Ok) { "user $newUserId created with token" } else { "HTTP $($adminUserCreate.Status) $($adminUserCreate.Data)" })

$adminUserShow = Invoke-JsonRequest -Method 'GET' -Url "$base/admin/users/$newUserId" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/admin/users/{user}' 'GET' $(if ($adminUserShow.Ok) { 'success' } else { 'error' }) $(if ($adminUserShow.Ok) { 'user details returned' } else { "HTTP $($adminUserShow.Status) $($adminUserShow.Data)" })

$adminUserRoles = Invoke-JsonRequest -Method 'PUT' -Url "$base/admin/users/$newUserId/roles" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" } -Body @{ role_names = @($updatedRoleName) }
$results += Add-Result '/api/admin/users/{user}/roles' 'PUT' $(if ($adminUserRoles.Ok) { 'success' } else { 'error' }) $(if ($adminUserRoles.Ok) { 'user roles synced' } else { "HTTP $($adminUserRoles.Status) $($adminUserRoles.Data)" })

$adminUserPerms = Invoke-JsonRequest -Method 'PUT' -Url "$base/admin/users/$newUserId/permissions" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" } -Body @{ permission_names = @($updatedPermName) }
$results += Add-Result '/api/admin/users/{user}/permissions' 'PUT' $(if ($adminUserPerms.Ok) { 'success' } else { 'error' }) $(if ($adminUserPerms.Ok) { 'user direct permissions synced' } else { "HTTP $($adminUserPerms.Status) $($adminUserPerms.Data)" })

$negativeAdminCustomer = Invoke-JsonRequest -Method 'GET' -Url "$base/admin/roles" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $customerToken" }
$negativeStatus = if (-not $negativeAdminCustomer.Ok -and $negativeAdminCustomer.Status -eq 403) { 'success' } else { 'error' }
$negativeDetail = if ($negativeStatus -eq 'success') { 'customer token correctly rejected with 403' } else { "Unexpected response: HTTP $($negativeAdminCustomer.Status) $($negativeAdminCustomer.Data)" }
$results += Add-Result '/api/admin/roles with customer token' 'GET' $negativeStatus $negativeDetail

$roleDelete = Invoke-JsonRequest -Method 'DELETE' -Url "$base/admin/roles/$roleId" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/admin/roles/{role}' 'DELETE' $(if ($roleDelete.Ok) { 'success' } else { 'error' }) $(if ($roleDelete.Ok) { 'role deleted' } else { "HTTP $($roleDelete.Status) $($roleDelete.Data)" })

$permDelete1 = Invoke-JsonRequest -Method 'DELETE' -Url "$base/admin/permissions/$permId1" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/admin/permissions/{permission}' 'DELETE' $(if ($permDelete1.Ok) { 'success' } else { 'error' }) $(if ($permDelete1.Ok) { 'permission deleted' } else { "HTTP $($permDelete1.Status) $($permDelete1.Data)" })

$customerLogout = Invoke-JsonRequest -Method 'POST' -Url "$base/customers/logout" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $customerToken" }
$results += Add-Result '/api/customers/logout' 'POST' $(if ($customerLogout.Ok) { 'success' } else { 'error' }) $(if ($customerLogout.Ok) { 'customer logged out' } else { "HTTP $($customerLogout.Status) $($customerLogout.Data)" })

$userLogout = Invoke-JsonRequest -Method 'POST' -Url "$base/users/logout" -Headers @{ Accept = 'application/json'; Authorization = "Bearer $userToken" }
$results += Add-Result '/api/users/logout' 'POST' $(if ($userLogout.Ok) { 'success' } else { 'error' }) $(if ($userLogout.Ok) { 'user logged out' } else { "HTTP $($userLogout.Status) $($userLogout.Data)" })

$results | Format-Table -AutoSize | Out-String -Width 240
