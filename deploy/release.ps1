param(
    [Parameter(Mandatory)][ValidateSet('dev', 'prod')][string]$Environment,
    [Parameter(Mandatory)][string]$Branch,
    [Parameter(Mandatory)][ValidatePattern('^[A-Za-z0-9._-]{1,100}$')][string]$Version,
    [switch]$Reset,
    [string]$SshHost = 'ghosty'
)

$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $true

$Workflow = 'build-images.yml'
$RunLookupAttempts = 30
$RemoteDirectory = "/opt/ghosty/$Environment"

function Assert-GitHubCli {
    if (-not (Get-Command gh -ErrorAction SilentlyContinue)) {
        throw 'GitHub CLI introuvable : winget install GitHub.cli, puis gh auth login.'
    }
}

function Start-ImageBuild {
    $request = [guid]::NewGuid().ToString('N').Substring(0, 8)
    gh workflow run $Workflow --ref $Branch -f "environment=$Environment" -f "version=$Version" -f "request=$request" | Out-Null
    return "$Environment $Version $request"
}

function Find-BuildRun([string]$Title) {
    foreach ($attempt in 1..$RunLookupAttempts) {
        Start-Sleep -Seconds 2
        $run = gh run list --workflow $Workflow --limit 20 --json 'databaseId,displayTitle' |
            ConvertFrom-Json |
            Where-Object displayTitle -eq $Title |
            Select-Object -First 1

        if ($run) {
            return $run.databaseId
        }
    }

    throw "Construction introuvable sur GitHub : $Title"
}

function Copy-StackFiles {
    scp "$PSScriptRoot/compose.yml" "$PSScriptRoot/deploy.sh" "$PSScriptRoot/stack.sh" "${SshHost}:$RemoteDirectory/"
    scp "$PSScriptRoot/environments/$Environment.env" "${SshHost}:$RemoteDirectory/environment.env"
}

function Invoke-RemoteDeploy {
    $resetOption = ''

    if ($Reset) {
        $resetOption = '--reset'
    }

    ssh $SshHost "chmod 0755 $RemoteDirectory/deploy.sh $RemoteDirectory/stack.sh && $RemoteDirectory/deploy.sh $Version $resetOption"
}

Assert-GitHubCli
$title = Start-ImageBuild
$runId = Find-BuildRun $title
Write-Host "Construction des images sur GitHub (run $runId)..."
gh run watch $runId --exit-status --interval 10
Copy-StackFiles
Invoke-RemoteDeploy
