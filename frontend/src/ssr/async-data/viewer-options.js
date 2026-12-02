export const viewerOptions = cookie => {
  if (!cookie) {
    return {}
  }

  return { headers: { Cookie: cookie } }
}
