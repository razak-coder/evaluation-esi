import api from '../api/axios';

const ReferentielService = {
  async getEnseignants() {
    const response = await api.get('/enseignants');
    return response.data;
  },
  async getMatieres() {
    const response = await api.get('/matieres');
    return response.data;
  },
  async getCriteres() {
    const response = await api.get('/criteres');
    return response.data;
  },
};

export default ReferentielService; 