
$zipName = "deploy.zip"
$exclude = @("node_modules", ".git", ".env", ".vscode", ".idea", "deploy.zip", "create_deploy_zip.ps1")

Write-Host "Creating $zipName..." -ForegroundColor Green

# Get all items in current directory
$items = Get-ChildItem -Path .

# Filter out excluded items
$itemsToZip = $items | Where-Object { $exclude -notcontains $_.Name }

# Create the zip
Compress-Archive -Path $itemsToZip.FullName -DestinationPath $zipName -Force

Write-Host "Done! Upload $zipName to your server." -ForegroundColor Cyan
