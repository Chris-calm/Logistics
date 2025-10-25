# Tailwind CSS Conversion Guide
## TNVS Logistics System - Modern UI/UX Redesign

### Overview
This guide explains the new Tailwind CSS-based design system for the TNVS Logistics admin panel.

---

## 🎨 Design System

### Color Palette
- **Primary Blue**: `#0ea5e9` (Sky Blue) - Main brand color
- **Secondary Purple**: `#a855f7` - Accent color
- **Success Green**: `#10b981` - Positive actions
- **Warning Orange**: `#f59e0b` - Alerts
- **Danger Red**: `#ef4444` - Errors/Delete actions
- **Neutral Gray**: `#6b7280` - Text and borders

### Typography
- **Font Family**: Inter (Google Fonts)
- **Headings**: Bold, 700-800 weight
- **Body**: Regular, 400 weight
- **Small Text**: 300 weight

---

## 📁 New File Structure

```
admin/
├── includes/
│   ├── header.php      # HTML head, Tailwind CDN, custom config
│   ├── topbar.php      # Top navigation bar
│   ├── sidebar.php     # Left sidebar navigation
│   └── footer.php      # Footer component
├── index_tailwind.php  # Example converted dashboard
└── [other pages].php   # To be converted
```

---

## 🔧 How to Convert Existing Pages

### Step 1: Replace Header
**Old:**
```php
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="css/app.css">
</head>
```

**New:**
```php
<?php
$page_title = 'Your Page Title';
$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';
include 'includes/header.php';
?>
```

### Step 2: Add Navigation
**New:**
```php
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>
```

### Step 3: Wrap Content
**Old:**
```html
<div class="content">
    <!-- content -->
</div>
```

**New:**
```html
<main class="lg:ml-64 pt-16 min-h-screen">
    <div class="p-6">
        <!-- content -->
    </div>
</main>
```

### Step 4: Add Footer
**New:**
```php
<?php include 'includes/footer.php'; ?>
```

---

## 🎯 Common Component Patterns

### Stats Card
```html
<div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-blue-100 text-sm font-medium mb-1">Label</p>
            <h3 class="text-3xl font-bold">Value</h3>
            <p class="text-blue-100 text-xs mt-2">
                <i class="fas fa-icon"></i> Description
            </p>
        </div>
        <div class="bg-white bg-opacity-20 rounded-full p-4">
            <i class="fas fa-icon text-3xl"></i>
        </div>
    </div>
</div>
```

### Button Styles
```html
<!-- Primary Button -->
<button class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
    <i class="fas fa-icon"></i> Button Text
</button>

<!-- Secondary Button -->
<button class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
    Cancel
</button>

<!-- Danger Button -->
<button class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
    <i class="fas fa-trash"></i> Delete
</button>
```

### Table
```html
<div class="bg-white rounded-xl shadow-lg overflow-hidden">
    <table class="w-full">
        <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Header
                </th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    Data
                </td>
            </tr>
        </tbody>
    </table>
</div>
```

### Modal
```html
<div id="modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-6 border-b border-gray-200">
            <h3 class="text-xl font-semibold text-gray-900">Modal Title</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="p-6">
            <!-- Modal Content -->
        </div>
        <div class="flex justify-end space-x-3 p-6 border-t border-gray-200">
            <button onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                Cancel
            </button>
            <button class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                Confirm
            </button>
        </div>
    </div>
</div>
```

### Form Input
```html
<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700 mb-2">
        <i class="fas fa-icon text-gray-400"></i> Label
    </label>
    <input type="text" 
           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
           placeholder="Placeholder">
</div>
```

### Alert/Notification
```html
<!-- Success -->
<div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg">
    <div class="flex items-center">
        <i class="fas fa-check-circle text-green-500 text-xl mr-3"></i>
        <p class="text-green-700 font-medium">Success message</p>
    </div>
</div>

<!-- Error -->
<div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
    <div class="flex items-center">
        <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
        <p class="text-red-700 font-medium">Error message</p>
    </div>
</div>
```

### Status Badge
```html
<!-- Success -->
<span class="px-3 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full">
    Active
</span>

<!-- Warning -->
<span class="px-3 py-1 bg-yellow-100 text-yellow-800 text-xs font-semibold rounded-full">
    Pending
</span>

<!-- Danger -->
<span class="px-3 py-1 bg-red-100 text-red-800 text-xs font-semibold rounded-full">
    Cancelled
</span>
```

---

## 📱 Responsive Design

### Breakpoints
- **sm**: 640px
- **md**: 768px
- **lg**: 1024px
- **xl**: 1280px
- **2xl**: 1536px

### Example Usage
```html
<!-- Stack on mobile, 2 columns on tablet, 3 on desktop -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <!-- Cards -->
</div>

<!-- Hide on mobile, show on desktop -->
<div class="hidden lg:block">
    <!-- Content -->
</div>

<!-- Full width on mobile, fixed width on desktop -->
<div class="w-full lg:w-64">
    <!-- Content -->
</div>
```

---

## ✨ Animation & Transitions

### Hover Effects
```html
<!-- Scale on hover -->
<div class="transform hover:scale-105 transition-transform">

<!-- Shadow on hover -->
<div class="hover:shadow-xl transition-shadow">

<!-- Color change on hover -->
<button class="bg-blue-500 hover:bg-blue-600 transition-colors">
```

### Loading States
```html
<button class="relative" disabled>
    <span class="opacity-0">Button Text</span>
    <div class="absolute inset-0 flex items-center justify-center">
        <i class="fas fa-spinner fa-spin"></i>
    </div>
</button>
```

---

## 🚀 Quick Start

1. **Test the new design:**
   - Visit `admin/index_tailwind.php`
   - Compare with old `admin/index.php`

2. **Convert a page:**
   - Copy your existing page
   - Replace header/footer with includes
   - Convert CSS classes to Tailwind
   - Test responsiveness

3. **Use the example:**
   - Reference `index_tailwind.php` for patterns
   - Copy component structures
   - Customize colors and content

---

## 📋 Conversion Checklist

- [ ] Replace custom CSS with Tailwind classes
- [ ] Add responsive breakpoints
- [ ] Implement hover/focus states
- [ ] Add loading states for buttons
- [ ] Test on mobile devices
- [ ] Verify print styles
- [ ] Check accessibility (ARIA labels)
- [ ] Optimize for performance

---

## 🎓 Resources

- **Tailwind CSS Docs**: https://tailwindcss.com/docs
- **Tailwind UI Components**: https://tailwindui.com/components
- **Alpine.js Docs**: https://alpinejs.dev/
- **Font Awesome Icons**: https://fontawesome.com/icons

---

## 💡 Tips

1. **Use Tailwind's utility-first approach** - Avoid custom CSS
2. **Leverage responsive prefixes** - `md:`, `lg:`, etc.
3. **Use Alpine.js for interactivity** - Already included
4. **Keep components reusable** - Extract to includes/
5. **Test across browsers** - Chrome, Firefox, Safari, Edge

---

## 🐛 Troubleshooting

**Issue**: Tailwind classes not working
**Solution**: Ensure CDN is loaded in header.php

**Issue**: Sidebar not responsive
**Solution**: Check Alpine.js is loaded

**Issue**: Icons not showing
**Solution**: Verify Font Awesome CDN link

---

## 📞 Support

For questions or issues with the conversion, refer to this guide or check the example files in the `includes/` directory.
