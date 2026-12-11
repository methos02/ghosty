---
paths:
  - "tests/**/*.test.js"
---
# Mock Node Builtin Modules

MUST spy on the real Node built-in with `vi.spyOn(fs, 'readFileSync')`, never replace it with `vi.mock('node:fs', factory)`: under load, an async factory can hand two instances of the fake module to the test and to the code under test, and the test fails at random.

Create the spies in `beforeEach`, keep them in named variables and restore each one in `afterEach` with `mockRestore()`. MUST NOT call `vi.restoreAllMocks()`: it also removes the global spies installed by `vitest.setup.js`.

```js
// BAD
vi.mock('node:fs', async () => (await import('&/utils/mocks/fs-mock.js')).createFsMock())

// GOOD
let readFileSpy

beforeEach(() => {
  readFileSpy = vi.spyOn(fs, 'readFileSync')
})

afterEach(() => {
  readFileSpy.mockRestore()
})
```

Reference: `tests/core/helpers/locale-helper/locale-helper.loadLocaleFiles.test.js`.
