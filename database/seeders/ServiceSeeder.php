<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['Web experiences', 'Web development', 'globe', 'Fast, accessible and conversion-focused websites built around your business goals.'],
            ['Business software', 'Custom software', 'code', 'Purpose-built platforms that simplify operations and help teams work smarter.'],
            ['Digital products', 'Web applications', 'layers', 'Secure, scalable applications designed for real workflows and growing users.'],
            ['Mobile solutions', 'Mobile applications', 'smartphone', 'Useful mobile experiences that keep your customers and teams connected.'],
            ['Digital growth', 'Digital marketing & SEO', 'trending-up', 'Insight-led campaigns that improve visibility, reach and qualified demand.'],
            ['Smarter operations', 'Automation & AI', 'cpu', 'Connect tools, reduce repetitive work and bring practical intelligence into processes.'],
            ['Experience design', 'UI/UX design', 'pen-tool', 'Research-driven interfaces and design systems people enjoy using.'],
            ['Online commerce', 'E-commerce solutions', 'shopping-cart', 'Storefronts, payments and order operations built to scale with your catalog.'],
            ['Infrastructure', 'Cloud & DevOps', 'cloud', 'Reliable deployments, CI/CD pipelines and monitoring for confident releases.'],
            ['Quality', 'QA & testing', 'shield-check', 'Automated and manual testing that keeps every release dependable.'],
            ['Advisory', 'IT consulting', 'compass', 'Technology strategy, architecture reviews and delivery roadmaps.'],
            ['Long-term care', 'Maintenance & support', 'life-buoy', 'Proactive monitoring, updates and responsive support after launch.'],
        ];

        foreach ($services as $i => [$eyebrow, $title, $icon, $short]) {
            Service::updateOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'title' => $title, 'eyebrow' => $eyebrow, 'icon' => $icon,
                    'short_description' => $short, 'sort_order' => $i + 1,
                    'is_active' => true, 'is_featured' => $i < 6,
                ]
            );
        }
    }
}
