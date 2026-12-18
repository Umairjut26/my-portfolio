<?php

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Maintainable structured knowledge base for Umair's AI Portfolio Assistant.
 * Edit this file to update profile details, skills, services, or projects
 * without modifying the main system prompt logic in chatbot/config.php.
 */
return [
    'profile' => [
        'name' => 'Muhammad Umair',
        'roles' => ['AI Engineer', 'Full Stack Developer'],
        'location' => 'Multan, Pakistan',
        'remote' => 'Available for remote roles and freelance projects worldwide (PKT, UTC+5)',
        'summary' => 'AI Engineer and Full Stack Developer with 4+ years of total development experience—spanning 3+ years of full-stack web development and 1+ year focused on AI/LLM engineering. Builds practical AI-powered applications, LLM agents, RAG systems, workflow automations, and scalable web applications.',
        'highlights' => [
            '4+ years total development experience',
            '1+ year focused on AI/LLM development',
            '20+ projects built',
            '10+ happy clients',
        ],
    ],

    'education' => [
        'BS Information Technology — Virtual University of Pakistan (Feb 2024 – Expected Jan 2028)',
        'Full-Stack Development — PNY Institute (2024)',
        'C++ and Introduction to Networks — Cisco Networking Academy',
    ],

    'work_history' => [
        'AI Engineer — Independent AI Development (2025 – Present): Developing LLM integrations, AI agents, RAG systems, multi-agent workflows, and automation pipelines using Python, LangChain, LangGraph, and modern AI APIs.',
        'LAMP Stack Developer — BixiSoft (2025 – 2026): Developed and maintained LAMP stack web applications, database design, server-side logic, and performance optimization.',
        'Full Stack Developer — Freelance (2025 – Present): Providing full-stack development services to global clients across WordPress, Shopify, MERN, and custom web applications.',
        'Full Stack Developer — PITB (2024): Built and maintained full-stack solutions across frontend, backend, and database layers.',
        'ERP Associate — Flipcost (2020 – 2024): Worked on e-commerce projects, online store setup, product listings, and payment/checkout integrations.',
    ],

    'skills' => [
        'AI & Generative AI' => ['Python', 'OpenAI API', 'Gemini API', 'Claude API', 'OpenRouter', 'Ollama', 'Prompt Engineering'],
        'AI Engineering & Frameworks' => ['LangChain', 'LangGraph', 'LCEL', 'RAG', 'Vector Databases', 'Embeddings', 'Semantic Search', 'Memory Systems', 'Function Calling', 'Tool Calling', 'MCP', 'AI Agents', 'ReAct Agents', 'Multi-Agent Systems'],
        'AI Automation & Backend' => ['FastAPI', 'n8n', 'REST APIs', 'AI Automation', 'PostgreSQL'],
        'Full Stack Web' => ['PHP', 'Laravel', 'JavaScript', 'React', 'Node.js', 'Express.js'],
        'Databases' => ['MySQL', 'MongoDB', 'PostgreSQL', 'Vector Databases'],
        'Frontend & Tools' => ['HTML', 'CSS', 'Bootstrap', 'Tailwind CSS', 'Git', 'GitHub', 'Figma'],
    ],

    'services' => [
        'AI Engineering: Custom AI Chatbots & Assistants, RAG Applications & Document Intelligence, Autonomous AI Agents & Multi-Agent Systems, Tool/Function Calling Apps, MCP-based AI Systems, and n8n AI Automation.',
        'Full Stack Web Development: Custom PHP/Laravel applications, WordPress & WooCommerce stores, Shopify storefronts, MERN/React web apps, REST API integrations, and scalable e-commerce solutions.',
        'UI/UX Design & Product Strategy: Wireframing, prototyping, visual identity design, technical consulting, and MVP development.',
    ],

    'web_projects' => [
        [
            'name' => 'Assembla',
            'url' => 'https://get.assembla.com/',
            'industry' => 'Developer Platform / Cloud Hosting & DevOps',
            'overview' => 'Managed cloud hosting platform for Perforce, SVN, and Git repositories with integrated tickets, wiki, and an MCP server connecting repositories to AI tools.',
            'purpose' => 'Developer platform marketing site showcasing enterprise source-code hosting, project management, compliance, and AI-tool integrations.',
            'tech' => ['WordPress'],
            'portfolio_role' => 'Featured Web Project demonstrating SaaS and developer-platform web presence.',
        ],
        [
            'name' => 'PrintSouq',
            'url' => 'https://www.printsouq.ae/',
            'industry' => 'E-Commerce / Custom Printing (Dubai & UAE)',
            'overview' => 'Online custom printing storefront in Dubai and the UAE for business cards, banners, T-shirts, drinkware, packaging, and corporate gifting.',
            'purpose' => 'Full e-commerce shopping experience with category browsing, search, customer accounts, wishlist/cart, and online ordering.',
            'tech' => ['WordPress', 'WooCommerce', 'React'],
            'portfolio_role' => 'Featured E-Commerce Project showcasing high-catalog WooCommerce and React storefront capabilities.',
        ],
        [
            'name' => 'Allied Transport',
            'url' => 'https://allied-transport.com/',
            'industry' => 'Transportation & Logistics',
            'overview' => 'Corporate website for Allied Transport Company presenting freight, heavy transport, and logistics services across regional industries.',
            'purpose' => 'Corporate web presence covering transport solutions, services, industries served, regional network, and client contact.',
            'tech' => ['WordPress', 'Elementor', 'PHP'],
            'portfolio_role' => 'Featured Transportation & Corporate Website in the portfolio.',
        ],
        [
            'name' => 'K9 Jets',
            'url' => 'https://www.k9jets.com/',
            'industry' => 'Aviation & Pet Travel',
            'overview' => 'Private jet charter platform enabling pet owners to travel with their pets in-cabin across international routes.',
            'purpose' => 'Flight discovery and online charter booking platform with route schedules, FAQs, pet documentation guidance, and checkout.',
            'tech' => ['WordPress', 'WooCommerce', 'Elementor', 'PHP'],
            'portfolio_role' => 'Featured Booking & Aviation Website demonstrating custom WooCommerce service booking flows.',
        ],
        [
            'name' => 'The Memento Group',
            'url' => 'https://www.themementogroup.com/',
            'industry' => 'E-Commerce / Sports Memorabilia',
            'overview' => 'Official sports memorabilia and collector platform (Memento Exclusives) for Formula 1, UFC, and MotoGP collectibles, show cars, and racing simulators.',
            'purpose' => 'Brand showcase and e-commerce storefront connecting motorsport rights holders and collectors worldwide.',
            'tech' => ['Shopify'],
            'portfolio_role' => 'Featured Shopify E-Commerce & Brand Project in the portfolio.',
        ],
        [
            'name' => 'Opendoor',
            'url' => 'https://www.opendoor.com/',
            'industry' => 'Real Estate / PropTech',
            'overview' => 'Digital real estate platform where homeowners can enter their address to request a cash offer and explore buying, selling, and mortgage options.',
            'purpose' => 'Interactive property-lookup landing experience streamlining home offers and real estate workflows.',
            'tech' => ['Next.js'],
            'portfolio_role' => 'Featured PropTech / Real Estate Web Application built with modern frontend architecture.',
        ],
        [
            'name' => 'Studio McGee',
            'url' => 'https://studio-mcgee.com/',
            'industry' => 'Interior Design & Home Decor',
            'overview' => 'Editorial and design portfolio website for Studio McGee showcasing interior design projects, visual stories, and home furnishings.',
            'purpose' => 'High-aesthetic brand portfolio, editorial content hub, and seamless navigation to McGee & Co.',
            'tech' => ['WordPress', 'Next.js'],
            'portfolio_role' => 'Featured Design & Lifestyle Website combining editorial CMS content with Next.js.',
        ],
        [
            'name' => 'Whitespark',
            'url' => 'https://whitespark.ca/',
            'industry' => 'SaaS & Local SEO / MarTech',
            'overview' => 'Local SEO software and citation services platform helping businesses improve local Google search visibility, manage listings, and track rankings.',
            'purpose' => 'SaaS product and service showcase highlighting local rank tracking, review management, and SEO solutions.',
            'tech' => ['WordPress'],
            'portfolio_role' => 'Featured SaaS & Marketing Website in the portfolio.',
        ],
        [
            'name' => 'BixiTech',
            'url' => 'https://bixitech.com/',
            'industry' => 'Robotics & Industrial Automation',
            'overview' => 'Industrial automation and robotics solutions website for Industry 4.0 across Pakistan, Dubai, and the USA.',
            'purpose' => 'Corporate showcase for robotics and AI-driven industrial solutions.',
            'tech' => ['Web Development'],
            'portfolio_role' => 'Featured Web Project.',
        ],
        [
            'name' => 'CertifyMe.pk',
            'url' => 'https://certifyme.pk/',
            'industry' => 'Education & Certification',
            'overview' => 'Digital certification platform for professional courses and skill verification in Pakistan.',
            'purpose' => 'Course certification and verification platform.',
            'tech' => ['Web Development'],
            'portfolio_role' => 'Featured Web Project.',
        ],
        [
            'name' => 'IslamicAsh',
            'url' => 'https://islamicash.com/',
            'industry' => 'FinTech / Islamic Banking',
            'overview' => 'Sharia-compliant digital banking platform offering ethical financial services.',
            'purpose' => 'Digital banking and FinTech web platform.',
            'tech' => ['Web Development'],
            'portfolio_role' => 'Featured Web Project.',
        ],
        [
            'name' => 'GlowMx Laser & Aesthetics',
            'url' => 'https://www.glowmxx.com/',
            'industry' => 'Healthcare, Medspa & Aesthetics',
            'overview' => 'Website for GentleMax Pro Plus laser hair removal and medical aesthetics clinic in Stafford & Houston, TX.',
            'purpose' => 'Service showcase and consultation booking presence.',
            'tech' => ['Web Development'],
            'portfolio_role' => 'Featured Web Project.',
        ],
        [
            'name' => 'Sales Analytics Panel',
            'url' => null,
            'industry' => 'Analytics & Business Dashboards',
            'overview' => 'Real-time sales tracking dashboard with interactive charts and performance metrics visualization (case study available on request).',
            'purpose' => 'Internal/client analytics dashboard.',
            'tech' => ['Full Stack'],
            'portfolio_role' => 'Featured Dashboard Project (case study available on request via the contact form).',
        ],
        [
            'name' => 'CRM Lead Manager',
            'url' => null,
            'industry' => 'CRM & Business Automation',
            'overview' => 'Customer relationship management system with lead tracking and automated follow-ups (case study available on request).',
            'purpose' => 'Lead management and CRM workflow tool.',
            'tech' => ['Full Stack'],
            'portfolio_role' => 'Featured CRM Project (case study available on request via the contact form).',
        ],
    ],

    'ai_projects' => [
        [
            'name' => 'Agency Knowledge Assistant',
            'url' => 'https://agencyknowledge.netlify.app/login',
            'industry' => 'Enterprise RAG & AI Agents (Live App)',
            'overview' => 'Multi-tenant client knowledge platform that centralizes agency documentation, briefs, and contracts with source-attributed RAG search, scope verification, and custom AI agent studio.',
            'tech' => ['RAG & Retrieval', 'AI Agents', 'Vector Search', 'React', 'FastAPI', 'Netlify'],
        ],
        [
            'name' => 'AI Chatbot',
            'url' => null,
            'industry' => 'Conversational AI',
            'overview' => 'AI-powered conversational application using modern LLM APIs with intelligent responses and tool integration.',
            'tech' => ['Python', 'LLM APIs', 'LangChain', 'API Integration'],
        ],
        [
            'name' => 'RAG Knowledge Assistant',
            'url' => null,
            'industry' => 'RAG & Document Retrieval',
            'overview' => 'AI knowledge assistant that retrieves relevant information from documents and knowledge sources before generating contextual answers.',
            'tech' => ['Python', 'RAG', 'Embeddings', 'Vector DB', 'LangChain'],
        ],
        [
            'name' => 'Multi-Agent Research System',
            'url' => null,
            'industry' => 'Multi-Agent Systems',
            'overview' => 'Collaborative multi-agent system where specialized AI agents work with external tools to search, retrieve, process, and generate research results.',
            'tech' => ['Python', 'LangGraph', 'LangChain', 'Gemini API', 'Tavily', 'AI Agents'],
        ],
        [
            'name' => 'AI CRM',
            'url' => null,
            'industry' => 'Enterprise AI & Lead Workflows',
            'overview' => 'AI-powered CRM system designed to automate customer interactions, lead management, data analysis, and intelligent workflows.',
            'tech' => ['Python', 'AI Agents', 'LLMs', 'APIs', 'Automation'],
        ],
        [
            'name' => 'AI Resume Builder',
            'url' => null,
            'industry' => 'GenAI Productivity Tools',
            'overview' => 'AI-powered resume generation and optimization system that tailors resumes for specific job opportunities.',
            'tech' => ['Python', 'LLM APIs', 'Prompt Engineering', 'AI Automation'],
        ],
        [
            'name' => 'AI Website Builder',
            'url' => null,
            'industry' => 'AI Automation & Web Generation',
            'overview' => 'AI-powered website generation workflow assisting with site structure, content, and frontend development.',
            'tech' => ['LLM APIs', 'AI Agents', 'Automation', 'Web Technologies'],
        ],
    ],

    'contact' => [
        'Email' => 'umairjut26@gmail.com',
        'WhatsApp' => 'https://wa.me/923246731001',
        'Contact Form' => 'Available on the portfolio website under the Contact section (#contact)',
        'Resume' => 'Downloadable CV available on the website (assets/resume.pdf)',
        'GitHub' => 'https://github.com/Umairjut26',
        'LinkedIn' => 'https://www.linkedin.com/in/muhammad-umair-629564425/',
        'Fiverr' => 'https://www.fiverr.com/sellers/umairs786/',
        'Upwork' => 'https://www.upwork.com/freelancers/~0166e95a402c1facd5',
    ],
];
