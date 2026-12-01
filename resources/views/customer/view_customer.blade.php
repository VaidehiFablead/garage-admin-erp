  @extends('layout.app')

  @section('title', 'Customer View')

  @section('content')
      <div class="content">
          <div class="page-header">
              <div class="page-title">
                  <h4>Customer View</h4>
              </div>

              <div class="page-btn">
                  <a href="{{ route('customer.list') }}" class="btn btn-added">
                      Back
                  </a>
              </div>
          </div>
          <div class="">
              <div class="card-body">
                  <div class="row">
                      <div class="col-xl-4 col-sm-4">
                          <div class="card">
                              <div class="card-body profile-card pt-4 d-flex flex-column align-items-center">
                                  <img src="" alt="Profile" class="img-fluid rounded-circle border"
                                      style="width: 150px; height: 150px; object-fit: cover;">
                                  <!-- profile-img.jpg -->
                                  <h5 class="mt-3"><span class="profile-name"></span></h5>
                                  <!-- <h4><span class="profile-role"></span></h4> -->
                              </div>
                          </div>
                      </div>
                      <div class="col-xl-8 col-sm-8">
                          <div class="card">
                              <div class="card-body pt-3">

                                  <div class="tab-content pt-2">

                                      <div class="tab-pane fade show active profile-overview" id="profile-overview">

                                          <h5 class="card-title">Profile Details</h5>

                                          <div class="row">
                                              <div class="col-lg-3 col-md-4 label">Name</div>
                                              <div class="col-lg-9 col-md-8"><span class="profile-name"></span></div>
                                          </div>
                                          <hr>
                                          <div class="row">
                                              <div class="col-lg-3 col-md-4 label">Email</div>
                                              <div class="col-lg-9 col-md-8"><span class="profile-email"></span></div>
                                          </div>
                                          <hr>
                                          <div class="row">
                                              <div class="col-lg-3 col-md-4 label">Contact Number</div>
                                              <div class="col-lg-9 col-md-8"><span class="profile-phone"></span></div>
                                          </div>
                                          <hr>
                                          <div class="row">
                                              <div class="col-lg-3 col-md-4 label">Address</div>
                                              <div class="col-lg-9 col-md-8"><span class="profile-address"></span></div>
                                          </div>
                                          <hr>
                                          <div class="row">
                                              <div class="col-lg-3 col-md-4 label">Coutry</div>
                                              <div class="col-lg-9 col-md-8"><span class="profile-country"></span></div>
                                          </div>
                                          <hr>
                                          <div class="row">
                                              <div class="col-lg-3 col-md-4 label">City</div>
                                              <div class="col-lg-9 col-md-8"><span class="profile-city"></span></div>
                                          </div>
                                          <hr>
                                          <div class="row">
                                              <div class="col-lg-3 col-md-4 label">State Code</div>
                                              <div class="col-lg-9 col-md-8"><span class="profile-state_code"></span></div>
                                          </div>
                                          <hr>
                                          <div class="row">
                                              <div class="col-lg-3 col-md-4 label">GST Number</div>
                                              <div class="col-lg-9 col-md-8"><span class="profile-gst_num"></span></div>
                                          </div>
                                      </div>
                                  </div>
                              </div>
                          </div>
                      </div>
                  </div>
              </div>
          </div>
      </div>


  @endsection
  @push('js')
      <script>
          $(document).ready(function() {
              var authToken = localStorage.getItem("authToken");
              let userId = '{{ $id }}';

              $.ajax({
                  url: `/api/customer/${userId}`,
                  method: 'GET',
                  headers: {
                      "Authorization": "Bearer " + authToken,
                  },
                  success: function(res) {
                      // Function to capitalize first letter of each word
                      function capitalizeWords(str) {
                          if (!str || str.trim() === '') return 'N/A';
                          return str.replace(/\b\w/g, function(char) {
                              return char.toUpperCase();
                          });
                      }
                      const stateNames = {
                          '01': 'Jammu & Kashmir',
                          '02': 'Himachal Pradesh',
                          '03': 'Punjab',
                          '04': 'Chandigarh',
                          '05': 'Uttarakhand',
                          '06': 'Haryana',
                          '07': 'Delhi',
                          '08': 'Rajasthan',
                          '09': 'Uttar Pradesh',
                          '10': 'Bihar',
                          '11': 'Sikkim',
                          '12': 'Arunachal Pradesh',
                          '13': 'Nagaland',
                          '14': 'Manipur',
                          '15': 'Mizoram',
                          '16': 'Tripura',
                          '17': 'Meghalaya',
                          '18': 'Assam',
                          '19': 'West Bengal',
                          '20': 'Jharkhand',
                          '21': 'Odisha',
                          '22': 'Chhattisgarh',
                          '23': 'Madhya Pradesh',
                          '24': 'Gujarat',
                          '25': 'Daman and Diu',
                          '26': 'Dadra and Nagar Haveli',
                          '27': 'Maharashtra',
                          '28': 'Andhra Pradesh',
                          '29': 'Karnataka',
                          '30': 'Goa',
                          '31': 'Lakshadweep',
                          '32': 'Kerala',
                          '33': 'Tamil Nadu',
                          '34': 'Pondicherry',
                          '35': 'Andaman and Nicobar Islands',
                          '36': 'Telangana',
                          '37': 'Andhra Pradesh',
                          '38': 'Ladakh'
                      };

                      function formatStateCode(code, name) {
                          if (!code) return 'N/A';
                          const normalizedCode = code.toString().padStart(2, '0');
                          const fallbackName = stateNames[normalizedCode] || '';
                          const displayName = (name && name.trim() !== '') ? name : fallbackName;
                          return displayName ? `${code} - ${displayName}` : code;
                      }

                      $('.profile-name').text(capitalizeWords(res.name));

                      $('.profile-email').text(res.email ?? 'N/A');
                      $('.profile-phone').text(res.phone ?? 'N/A');
                      $('.profile-role').text(res.role ?? 'N/A');
                      $('.profile-gst_num').text(res.gst_num ?? 'N/A');
                      $('.profile-state_code').text(formatStateCode(res.state_code, res.state_name));
                      $('.profile-address').text(res.address && res.address.trim() !== '' ? res.address :
                          'N/A');
                      $('.profile-country').text(capitalizeWords(res.country));
                      $('.profile-city').text(capitalizeWords(res.city));

                      let storageBaseUrl = '{{ rtrim(asset('storage'), '/') }}';
                      let defaultAvatarUrl = '{{ rtrim(env('ImagePath'), '/') }}/admin/assets/img/customer/customer5.jpg';

                      if (res.profile_image) {
                          let cleanPath = String(res.profile_image).replace(/^\/+/, '');
                          $('img[alt="Profile"]')
                              .attr('src', `${storageBaseUrl}/${cleanPath}`)
                              .off('error')
                              .on('error', function() {
                                  $(this).attr('src', defaultAvatarUrl);
                              });
                      } else {
                          $('img[alt="Profile"]').attr('src', defaultAvatarUrl);
                      }
                  },
                  error: function(err) {
                      Swal.fire("Error!", "Customer not found!", "error");
                      // window.location.href = "{{ route('customer.list') }}";
                  }
              });
          });
      </script>
  @endpush
