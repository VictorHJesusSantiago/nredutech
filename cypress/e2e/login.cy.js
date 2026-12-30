describe('Testes de Login', () => {

  beforeEach(() => {
    cy.visit('/login');
  });

  it('deve falhar ao tentar logar com credenciais inválidas', () => {
    cy.get('input[name="email"]').type('usuario@errado.com');
    cy.get('input[name="password"]').type('senhaerrada');
    cy.get('button[type="submit"]').click();
    cy.url().should('include', '/login');
    
    cy.contains('Estas credenciais não correspondem');
  });

  it('deve logar com sucesso com credenciais de admin', () => {
    const adminEmail = Cypress.env('ADMIN_EMAIL');
    const adminPassword = Cypress.env('ADMIN_PASSWORD');

    if (!adminEmail || !adminPassword) {
      throw new Error('Configure ADMIN_EMAIL e ADMIN_PASSWORD no ambiente do Cypress.');
    }

    cy.get('input[name="email"]').type(adminEmail);
    cy.get('input[name="password"]').type(adminPassword);
    cy.get('button[type="submit"]').click();

    cy.url().should('eq', Cypress.config().baseUrl + '/'); 
    
    cy.contains('Dashboard');
  });

});
