<?php
/**
 * FAQ page data layer.
 *
 * Categories and questions are stored as a nested repeater so both levels can
 * be edited freely in WordPress. The bundled zh/en sources remain only as
 * fallback/default sources and never override content saved in the database.
 *
 * @version 3.11.40
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('hireai_faq_default_categories')) {
    /**
     * Parse the bundled FAQ source into category/question arrays.
     *
     * @param string $lang Language code.
     * @return array[]
     */
    function hireai_faq_default_categories($lang = 'zh') {
        static $defaults = [];
        $lang = 'en' === $lang ? 'en' : 'zh';

        if (isset($defaults[$lang])) {
            return $defaults[$lang];
        }

        $file = get_theme_file_path("assets/content/faq-content-{$lang}.txt");
        $raw  = file_exists($file) ? (string) file_get_contents($file) : '';
        $parsed = [];

        if ('' === trim($raw)) {
            return $defaults[$lang] = [];
        }

        $raw = str_replace(["\r\n", "\r"], "\n", $raw);

        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);

            if ('' === $line) {
                continue;
            }

            if (preg_match('/^([0-9]+)\.\s*(.*)$/', $line, $matches)) {
                $parsed[] = [
                    'category_label' => $matches[2],
                    'faq_entries'    => [],
                ];
                continue;
            }

            if (empty($parsed)) {
                continue;
            }

            if (1 === preg_match('/^Q[0-9]+\./', $line)) {
                $question_start = (int) strpos($line, '.') + 1;
                $parsed[count($parsed) - 1]['faq_entries'][] = [
                    'question' => ltrim(substr($line, $question_start)),
                    'answer'   => '',
                ];
                continue;
            }

            $last_index = count($parsed) - 1;
            $entries    = &$parsed[$last_index]['faq_entries'];

            if (!empty($entries)) {
                $entries[count($entries) - 1]['answer'] = trim($entries[count($entries) - 1]['answer'] . ' ' . $line);
            }

            unset($entries);
        }

        $defaults[$lang] = array_values(array_filter($parsed, static function ($category) {
            return '' !== $category['category_label'] && !empty($category['faq_entries']);
        }));

        return $defaults[$lang];
    }
}

if (!function_exists('hireai_faq_why_hireai_seed_items')) {
    /**
     * Return the six bilingual Q&A rows for the why-hireai category.
     *
     * @param string $lang zh|en
     * @return array[]
     */
    function hireai_faq_why_hireai_seed_items($lang) {
        if ('en' === $lang) {
            return [
                [
                    'question' => 'If general AI tools are already widely available, why should I work with HireAIPeople?',
                    'answer' => <<<'TXT'
General AI models have made remarkable progress in reasoning, creativity, and overall output quality. They are powerful, widely available tools, and we believe their development creates more opportunities for everyone. But having access to a powerful AI model is not the same as knowing how to consistently turn it into a practical business solution. At HireAIPeople, our AI digital employees and agents are built with defined professional roles, specialized logic, and task-oriented configurations. They are further developed through hundreds of case-based training exercises, accumulated workflows, and an expanding library of skills. More importantly, they work under the guidance of experienced human professionals who understand your requirements, select the right approach, coordinate the process, and review the results. The difference is not simply access to AI. It's how AI is configured, guided, and applied to solve your specific problems.
TXT
                ],
                [
                    'question' => "What makes HireAIPeople's AI digital employees and agents different from general AI?",
                    'answer' => <<<'TXT'
General AI is designed to handle a wide range of questions and tasks. Our AI digital employees and agents are designed around specific professional roles and practical applications. Each specialist has its own role definition, working logic, task workflows, and specialized skills. Through repeated case-based practice and continuous refinement, they develop more structured ways to approach specific types of work. Rather than starting from a blank conversation every time, they can work within established processes and task-specific frameworks, guided by human professionals. This helps us deliver work that is more focused, consistent, and aligned with your actual business needs.
TXT
                ],
                [
                    'question' => 'Does HireAIPeople use its own AI models?',
                    'answer' => <<<'TXT'
We focus on building practical AI capabilities rather than developing a general-purpose foundation model from scratch. We integrate and apply advanced AI models and tools, then build specialized digital employees, agents, workflows, and skills around them. This allows us to benefit from advances across the AI ecosystem while concentrating our efforts on what matters most: making AI useful, reliable, and applicable to real-world work.
TXT
                ],
                [
                    'question' => 'How do you keep your AI digital employees up to date?',
                    'answer' => <<<'TXT'
AI is evolving rapidly, and we believe staying current is essential. We continuously follow developments in foundation models, AI applications, tools, and automation capabilities. As new technologies emerge, we evaluate and integrate relevant improvements into our workflows, skills, and service delivery. Our AI specialists are not static products. They are continuously refined as technology advances and as we gain more practical experience from real projects.
TXT
                ],
                [
                    'question' => 'Why do I need human experts if AI can already do so much?',
                    'answer' => <<<'TXT'
Because your time and expertise are valuable. You understand your industry, your customers, your business challenges, and the practical realities of your work. But exploring AI tools, learning how to use them, and managing complex AI workflows can take time away from what you do best. That's where we come in. You bring your industry knowledge, goals, and real-world requirements. Our human experts act as the bridge between your needs and AI capabilities — translating your requirements into workable approaches, coordinating specialized AI employees, and reviewing the final results. You focus on your business. We focus on making AI work for it.
TXT
                ],
                [
                    'question' => 'What is the real value of working with HireAIPeople?',
                    'answer' => <<<'TXT'
It's the combination of human expertise, specialized AI capabilities, and practical execution. You don't need to learn every AI tool, experiment with countless prompts, or manage multiple agents yourself. You simply communicate with a human expert, explain what you want to achieve, and let us coordinate the work behind the scenes. Human expertise guides the process. AI accelerates the execution. Human review ensures the work is ready for delivery. We believe the future is not about choosing between humans and AI. It's about bringing them together so both can do what they do best.
TXT
                ],
            ];
        }

        return [
            [
                'question' => '已经有通用大模型可用，为什么还要和 HireAIPeople 合作？',
                'answer' => <<<'TXT'
通用大模型在推理、创造力和整体输出质量上进步很大，它们强大且随处可用，我们也认为这些进步会给所有人带来更多机会。但“能用到强大的模型”和“能稳定地把它变成可落地的业务方案”是两件事。HireAIPeople 的 AI 数字员工与智能体，是按明确的专业角色、专业逻辑和任务目标配置出来的；在此之上，我们通过数百个案例的反复演练、沉淀的工作流和不断扩充的技能库持续打磨它们。更重要的是，它们在有经验的人工专业人员引导下工作——由人来理解你的需求、选择路径、协调过程、审核结果。差别不在于“有没有 AI 可用”，而在于 AI 如何被配置、被引导、被应用来解决你的具体问题。
TXT
            ],
            [
                'question' => '你们的 AI 数字员工和智能体，与通用 AI 有什么不同？',
                'answer' => <<<'TXT'
通用 AI 是为广谱问题设计的；我们的数字员工是按具体专业角色和实际应用场景设计的。每一位专家都有自己的角色定义、工作逻辑、任务工作流和专属技能。通过反复的案例演练与持续打磨，它们对某一类工作形成了更有章法的处理方式。它们不是每次从一张白纸的对话开始，而是在既定流程和任务框架内工作，并由人工专业人员把关。这让我们交付的工作更聚焦、更一致，也更贴合你真实的业务需求。
TXT
            ],
            [
                'question' => '你们用的是自己训练的模型吗？',
                'answer' => <<<'TXT'
我们专注的是把 AI 变成可用能力，而不是从零训练一个通用基础模型。我们整合并应用业界先进的模型与工具，然后在它们之上构建专属的数字员工、智能体、工作流和技能。这样我们能持续受益于整个 AI 生态的进步，同时把精力集中在最重要的事上：让 AI 真正可用、可靠、能落到实际工作中。
TXT
            ],
            [
                'question' => '你们的 AI 数字员工如何保持更新？',
                'answer' => <<<'TXT'
AI 演进很快，跟上它是必须的。我们持续跟踪基础模型、AI 应用、工具与自动化能力的进展；新技术出现时，会评估并把相关改进整合进工作流、技能和交付方式。我们的 AI 专家不是静态产品，它会随着技术进步和真实项目经验的积累不断被打磨。
TXT
            ],
            [
                'question' => '既然 AI 已经能做这么多，为什么还需要人工专家？',
                'answer' => <<<'TXT'
因为你的时间和专业判断很宝贵。你懂你的行业、客户、业务难题和现场的真实约束；但摸索 AI 工具、学习怎么用、管理复杂的 AI 工作流，会占掉你最擅长的那部分时间。这正是我们的位置：你带来行业知识、目标和真实需求，我们的人工专家作为桥梁，把它们翻译成可执行的方案，协调专属 AI 员工，并审核最终结果。你专注业务，我们专注让 AI 为业务服务。
TXT
            ],
            [
                'question' => '和 HireAIPeople 合作，真正的价值是什么？',
                'answer' => <<<'TXT'
是人工专业能力、专属 AI 能力和实际执行力的结合。你不需要学每一个 AI 工具、不需要反复试提示词、也不需要自己管理一堆智能体。你只需要和一位人工专家沟通，说清你想达成什么，剩下的协调交给我们。人工专业引导过程，AI 加速执行，人工审核保证交付可用。我们相信未来不是在人和 AI 之间二选一，而是让两者各自发挥所长、合在一起工作。
TXT
            ],
        ];
    }
}

if (!function_exists('hireai_faq_why_hireai_seed_payload')) {
    /**
     * Canonical source of the why-hireai category metadata and Q&A content.
     *
     * The automatic migration in functions.php and the WP-CLI seeder both read
     * this payload so the bundled content only exists once.
     *
     * @return array<string,array{category:array<string,mixed>,items:array<int,array{question:string,answer:string}>}>
     */
    function hireai_faq_why_hireai_seed_payload() {
        return [
            'zh' => [
                'category' => [
                    'category_key'   => 'why-hireai',
                    'category_label' => '为什么选择 HireAIPeople？',
                    'kicker'         => 'THE DIFFERENCE',
                    'intro'          => '你带来专业，我们架起通往 AI 的桥。',
                    'featured'       => 1,
                ],
                'items' => hireai_faq_why_hireai_seed_items('zh'),
            ],
            'en' => [
                'category' => [
                    'category_key'   => 'why-hireai',
                    'category_label' => 'Why HireAIPeople?',
                    'kicker'         => 'THE DIFFERENCE',
                    'intro'          => 'You Bring the Expertise. We Bridge the AI.',
                    'featured'       => 1,
                ],
                'items' => hireai_faq_why_hireai_seed_items('en'),
            ],
        ];
    }
}

if (!function_exists('hireai_faq_why_hireai_category_row')) {
    /**
     * Build one ACF repeater row from the canonical why-hireai payload.
     *
     * @param string $lang zh|en
     * @return array
     */
    function hireai_faq_why_hireai_category_row($lang = 'zh') {
        $lang = ('en' === $lang) ? 'en' : 'zh';
        $payload = hireai_faq_why_hireai_seed_payload();
        $row = $payload[$lang]['category'];
        $row['faq_entries'] = $payload[$lang]['items'];
        return $row;
    }
}

add_action('acf/init', 'hireai_register_faq_data_fields', 20);

if (!function_exists('hireai_register_faq_data_fields')) {
    /**
     * Register the free-form FAQ category/question field group.
     */
    function hireai_register_faq_data_fields() {
        if (!function_exists('acf_add_local_field_group')) {
            return;
        }

        $zh_defaults = hireai_faq_default_categories('zh');
        $en_defaults = hireai_faq_default_categories('en');

        acf_add_local_field_group([
            'key'    => 'group_page_faq_data_v2',
            'title'  => '常见问题 · 自由分类与问答（v3.8）',
            'fields' => [
                [
                    'key'          => 'field_faq_data_categories_zh',
                    'label'        => '中文 FAQ 分类',
                    'name'         => 'faq_data_categories_zh',
                    'type'         => 'repeater',
                    'instructions' => '每行一个左侧分类；在分类内自由增删右侧问答。前台按此顺序渲染。',
                    'layout'       => 'block',
                    'button_label' => '➕ 添加分类',
                    'default_value'=> $zh_defaults,
                    'sub_fields'   => [
                        [
                            'key'   => 'field_faq_category_label_zh',
                            'label' => '分类名称',
                            'name'  => 'category_label',
                            'type'  => 'text',
                        ],
                        [
                            'key'          => 'field_faq_category_key_zh',
                            'label'        => '分类标识（key）',
                            'name'         => 'category_key',
                            'type'         => 'text',
                            'instructions' => '稳定标识，供模板与脚本匹配（如 why-hireai）；旧分类可留空。',
                        ],
                        [
                            'key'          => 'field_faq_category_kicker_zh',
                            'label'        => '分类眉题（kicker）',
                            'name'         => 'kicker',
                            'type'         => 'text',
                            'instructions' => '可选。显示在分类问答列表前，例如 THE DIFFERENCE。',
                        ],
                        [
                            'key'          => 'field_faq_category_intro_zh',
                            'label'        => '分类引言',
                            'name'         => 'intro',
                            'type'         => 'textarea',
                            'rows'         => 2,
                            'instructions' => '可选。显示在分类问答列表前的品牌主张或说明。',
                        ],
                        [
                            'key'           => 'field_faq_category_featured_zh',
                            'label'         => '重点分类（保留字段，当前版本不使用）',
                            'name'          => 'featured',
                            'type'          => 'true_false',
                            'ui'            => 1,
                            'default_value' => 0,
                            'instructions'  => '保留字段，当前版本不使用。v3.13.1 起前台不再据此改变背景、边框或金条；数据保留，可安全留空。',
                        ],
                        [
                            'key'           => 'field_faq_data_entries_zh',
                            'label'         => '问答列表',
                            'name'          => 'faq_entries',
                            'type'          => 'repeater',
                            'layout'        => 'block',
                            'button_label'  => '➕ 添加问答',
                            'sub_fields'    => [
                                [
                                    'key'   => 'field_faq_data_question_zh',
                                    'label' => '问题',
                                    'name'  => 'question',
                                    'type'  => 'text',
                                ],
                                [
                                    'key'       => 'field_faq_data_answer_zh',
                                    'label'     => '答案',
                                    'name'      => 'answer',
                                    'type'      => 'textarea',
                                    'rows'      => 4,
                                    'new_lines' => 'br',
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'key'          => 'field_faq_data_categories_en',
                    'label'        => 'English FAQ categories',
                    'name'         => 'faq_data_categories_en',
                    'type'         => 'repeater',
                    'instructions' => 'Add any number of categories; add any number of Q&A rows inside each category. Leave empty to use the legacy FAQ fields.',
                    'layout'       => 'block',
                    'button_label' => '➕ Add category',
                    'default_value'=> $en_defaults,
                    'sub_fields'   => [
                        [
                            'key'   => 'field_faq_category_label_en',
                            'label' => 'Category label',
                            'name'  => 'category_label',
                            'type'  => 'text',
                        ],
                        [
                            'key'          => 'field_faq_category_key_en',
                            'label'        => 'Category key',
                            'name'         => 'category_key',
                            'type'         => 'text',
                            'instructions' => 'Stable identifier used by templates and scripts (e.g. why-hireai). Leave empty for legacy categories.',
                        ],
                        [
                            'key'          => 'field_faq_category_kicker_en',
                            'label'        => 'Category kicker',
                            'name'         => 'kicker',
                            'type'         => 'text',
                            'instructions' => 'Optional. Displayed above the category Q&A list, e.g. THE DIFFERENCE.',
                        ],
                        [
                            'key'          => 'field_faq_category_intro_en',
                            'label'        => 'Category intro',
                            'name'         => 'intro',
                            'type'         => 'textarea',
                            'rows'         => 2,
                            'instructions' => 'Optional. Brand statement or explanation displayed above the category Q&A list.',
                        ],
                        [
                            'key'           => 'field_faq_category_featured_en',
                            'label'         => 'Featured category (retained field, unused in current version)',
                            'name'          => 'featured',
                            'type'          => 'true_false',
                            'ui'            => 1,
                            'default_value' => 0,
                            'instructions'  => 'Retained field, unused in the current version. Since v3.13.1 the front end no longer changes background, border, or gold bar based on this value. Data is kept; leaving it empty is safe.',
                        ],
                        [
                            'key'          => 'field_faq_data_entries_en',
                            'label'        => 'Questions & answers',
                            'name'         => 'faq_entries',
                            'type'         => 'repeater',
                            'layout'       => 'block',
                            'button_label' => '➕ Add Q&A',
                            'sub_fields'   => [
                                [
                                    'key'   => 'field_faq_data_question_en',
                                    'label' => 'Question',
                                    'name'  => 'question',
                                    'type'  => 'text',
                                ],
                                [
                                    'key'       => 'field_faq_data_answer_en',
                                    'label'     => 'Answer',
                                    'name'      => 'answer',
                                    'type'      => 'textarea',
                                    'rows'      => 4,
                                    'new_lines' => 'br',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'location' => [
                [['param' => 'page_template', 'operator' => '==', 'value' => 'page-faq.php']],
            ],
            'menu_order' => 6,
            'active'     => true,
        ]);
    }
}
