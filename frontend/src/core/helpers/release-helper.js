import fs from 'node:fs'
import path from 'node:path'

const DEPLOYED_VERSION_FILE = '../.deployed-version'

const version = projectDirectory => {
  if (process.env.GHOSTY_APP_VERSION) {
    return process.env.GHOSTY_APP_VERSION
  }

  const deployedVersionPath = path.resolve(projectDirectory, DEPLOYED_VERSION_FILE)
  if (fs.existsSync(deployedVersionPath)) {
    return fs.readFileSync(deployedVersionPath, 'utf8').trim()
  }

  const packageJson = JSON.parse(
    fs.readFileSync(path.resolve(projectDirectory, 'package.json'), 'utf8'),
  )

  return packageJson.version
}

export const releaseHelper = {
  version,
}
