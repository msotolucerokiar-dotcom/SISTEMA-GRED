const managerHeaderMenus = '.manager-account[open]';

const managerSidebarDisclosure = document.querySelector('.manager-sidebar__nav-disclosure');
const managerTabletNavigation = window.matchMedia('(max-width: 1199px)');

const syncManagerSidebar = () => {
  if (!managerSidebarDisclosure) return;
  managerSidebarDisclosure.open = !managerTabletNavigation.matches;
};

syncManagerSidebar();
managerTabletNavigation.addEventListener('change', syncManagerSidebar);

document.addEventListener('pointerdown', (event) => {
  document.querySelectorAll(managerHeaderMenus).forEach((menu) => {
    if (!menu.contains(event.target)) menu.open = false;
  });
});

document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  document.querySelectorAll(managerHeaderMenus).forEach((menu) => {
    menu.open = false;
    menu.querySelector('summary')?.focus();
  });
});
