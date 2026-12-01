# OL AI

AI chat assistant for [OpenLucius](https://www.drupal.org/project/openlucius).
End-users can ask questions about the messages, tasks, posts, notebooks, files,
stories, comments and activity in their groups. All tools are **read-only** and
only return content from groups the current user is a member of.

> **Experimental.** This module is under active development. Its tools,
> configuration and behaviour may change between releases without an upgrade
> path. Do not rely on it in production yet.

This module is optional: OpenLucius itself has no AI dependencies. Enabling
`ol_ai` requires the Drupal AI ecosystem, which you add to your own project.

## Requirements

- OpenLucius (provides `ol_main` and `ol_members`)
- [AI](https://www.drupal.org/project/ai) (`ai`, `ai_assistant_api`, `ai_chatbot`)
- [AI Agents](https://www.drupal.org/project/ai_agents)
- [Key](https://www.drupal.org/project/key)
- An AI provider module of your choice (see below)

## Installation

`ol_ai` ships with OpenLucius, but its dependencies do not: Composer does not
read a module's own `composer.json` when the module is part of the profile.
Add the AI packages to your project first, then enable the module:

```
composer require drupal/ai:^1.5 drupal/ai_agents:^1.3 drupal/key:^1.23
drush en ol_ai
```

### Choose an AI provider

`ol_ai` does not depend on a specific LLM vendor; which provider you use is up
to you. Install any [Drupal AI provider](https://www.drupal.org/project/ai)
module whose models support chat with function calling (tool use), for
example:

```
composer require drupal/ai_provider_openai
drush en ai_provider_openai
```

Other providers (Anthropic, Mistral, Ollama for self-hosted models, and more)
work the same way. Choose a model that handles tool calling well: the assistant
depends on it to look up content.

Until these packages are installed, Drupal will not let you enable `ol_ai`;
the Extend page lists the missing modules. Because the module is marked
experimental, Drupal shows a warning when you enable it.

To remove it again, uninstall the module first (`drush pmu ol_ai`), then remove
the packages with `composer remove`.

## Configuration

1. Add your provider's API key at `/admin/config/system/keys` (Key module).
   Use the environment provider to keep the secret out of exported config.
2. Configure the provider module and select that key
   (under `/admin/config/ai/providers`).
3. Set the default **Chat** provider and model at `/admin/config/ai/settings`.
   The assistant uses this default. To pin a specific provider or model for
   the assistant only, edit it at `/admin/config/ai/ai-assistant/ol_assistant`.
4. The assistant (`ol_assistant`) and agent (`ol_assistant_agent`) are
   installed automatically. When the `ol_base` theme is present, the chat block
   is placed as well (bottom-right).

On install, the `authenticated` role is granted `access deepchat api`.

## Tools

| Tool                     | Purpose                                    |
|--------------------------|--------------------------------------------|
| `ol_ai:list_my_groups`   | Groups the current user is a member of     |
| `ol_ai:search_content`   | Search content in the user's groups        |
| `ol_ai:get_item`         | Full text and comments of a single item    |
| `ol_ai:recent_activity`  | Recent activity stream                     |
| `ol_ai:my_tasks`         | Tasks assigned to the current user         |
