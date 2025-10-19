# List of actions

In order to improve stability, scalability, security, and maintainability.

## By order of priority

- [x] Review documentation and implement containerisation (reproduce errors)
  - [x] Fix website.conf missing `/sample/` prefix on url regex
  - [ ] Fix embed tags from response content to render properly (identified)
- [x] Handle API request failures and retry when possible (log errors)
  - [x] Correct `$_GET` index checks on conditions
- [x] Refactor code into a framework (similar to other internal projects)
  - [ ] Move API credentials to .env file (identified)
- [x] Refactor HTML into a view renderer class (home.html.twig)
- [x] Refactor http client as a service class (TheJournalApi)
  - [x] Move API credentials to .env file
- [ ] Review project logging and storage to use cloud or cache
- [ ] Add unit tests and integration tests (validating security and functionality)
